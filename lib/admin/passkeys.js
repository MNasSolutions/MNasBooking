const crypto=require("crypto");
const {generateRegistrationOptions,verifyRegistrationResponse,generateAuthenticationOptions,verifyAuthenticationResponse}=require("@simplewebauthn/server");
const {currentAdmin,json,supabase,setCookie,issueCookie}=require("../admin-auth");
const secret=()=>process.env.ADMIN_SESSION_SECRET||"";
function rp(req){const origin=req.headers.origin||("https://"+(req.headers.host||"mnasbooking.vercel.app"));const u=new URL(origin);return {origin:u.origin,rpID:u.hostname}}
function signed(value){const body=Buffer.from(JSON.stringify(value)).toString("base64url");const sig=crypto.createHmac("sha256",secret()).update(body).digest("base64url");return body+"."+sig}
function readSigned(value){try{const [body,sig]=String(value||"").split(".");const expected=crypto.createHmac("sha256",secret()).update(body).digest("base64url");if(!body||!sig||!crypto.timingSafeEqual(Buffer.from(sig),Buffer.from(expected)))return null;const data=JSON.parse(Buffer.from(body,"base64url").toString());return data.exp>Date.now()?data:null}catch{return null}}
function setChallenge(res,challenge,kind){res.setHeader("Set-Cookie","mnas_passkey="+encodeURIComponent(signed({challenge,kind,exp:Date.now()+5*60*1000}))+"; Path=/; HttpOnly; Secure; SameSite=Strict; Max-Age=300")}
function clearChallenge(res){const current=res.getHeader("Set-Cookie");const expired="mnas_passkey=; Path=/; HttpOnly; Secure; SameSite=Strict; Max-Age=0";res.setHeader("Set-Cookie",current?(Array.isArray(current)?[...current,expired]:[current,expired]):expired)}
async function handle(req,res){
 if(!secret())return json(res,503,{error:"Passkey sign-in is not configured. Contact the Super Admin."});
 const action=String(req.body?.action||"");
 try{
  const {origin,rpID}=rp(req);
  if(action==="register-options"){
   const admin=await currentAdmin(req);if(!admin)return json(res,401,{error:"Sign in with your password first."});
   const rows=await supabase("admin_accounts?select=passkey_credential_id&id=eq."+encodeURIComponent(admin.id)+"&limit=1");
   if(rows?.[0]?.passkey_credential_id)return json(res,409,{error:"A passkey is already registered for this account."});
   const options=await generateRegistrationOptions({rpName:"M Nas Admin",rpID,userName:admin.email,userDisplayName:admin.email,userID:Buffer.from(String(admin.id)),attestationType:"none",authenticatorSelection:{residentKey:"preferred",userVerification:"required"}});
   setChallenge(res,options.challenge,"register");return json(res,200,options);
  }
  if(action==="register-verify"){
   const admin=await currentAdmin(req);if(!admin)return json(res,401,{error:"Your admin session has expired. Sign in again."});
   const cookie=(req.headers.cookie||"").match(/(?:^|;\s*)mnas_passkey=([^;]+)/);const saved=readSigned(cookie?decodeURIComponent(cookie[1]):"");
   if(!saved||saved.kind!=="register")return json(res,400,{error:"Passkey setup expired. Please try again."});
   const verification=await verifyRegistrationResponse({response:req.body.response,expectedChallenge:saved.challenge,expectedOrigin:origin,expectedRPID:rpID,requireUserVerification:true});
   if(!verification.verified||!verification.registrationInfo)return json(res,400,{error:"Your device could not verify the passkey."});
   const info=verification.registrationInfo;const credential=info.credential||{id:info.credentialID?Buffer.from(info.credentialID).toString("base64url"):null,publicKey:info.credentialPublicKey,counter:info.counter,transports:req.body.response?.response?.transports||[]};
   if(!credential.id||!credential.publicKey)return json(res,400,{error:"Passkey registration returned incomplete credential data."});
   await supabase("admin_accounts?id=eq."+encodeURIComponent(admin.id),{method:"PATCH",body:JSON.stringify({passkey_credential_id:credential.id,passkey_public_key:Buffer.from(credential.publicKey).toString("base64"),passkey_counter:credential.counter||0,passkey_transports:credential.transports||[]})});
   clearChallenge(res);return json(res,200,{ok:true});
  }
  if(action==="login-options"){
   const email=String(req.body?.email||"").trim().toLowerCase();if(!email)return json(res,400,{error:"Enter your administrator email first."});
   const rows=await supabase("admin_accounts?select=id,email,is_active,passkey_credential_id,passkey_transports&email=eq."+encodeURIComponent(email)+"&limit=1");
   const admin=rows?.[0];if(!admin||!admin.is_active||!admin.passkey_credential_id)return json(res,404,{error:"No passkey is registered for this account. Use your password to sign in."});
   const options=await generateAuthenticationOptions({rpID,userVerification:"required",allowCredentials:[{id:admin.passkey_credential_id,transports:admin.passkey_transports||[]}]});
   setChallenge(res,options.challenge,"login:"+admin.id);return json(res,200,options);
  }
  if(action==="login-verify"){
   const email=String(req.body?.email||"").trim().toLowerCase();const cookie=(req.headers.cookie||"").match(/(?:^|;\s*)mnas_passkey=([^;]+)/);const saved=readSigned(cookie?decodeURIComponent(cookie[1]):"");
   if(!saved||!saved.kind.startsWith("login:"))return json(res,400,{error:"Passkey sign-in expired. Please try again."});
   const rows=await supabase("admin_accounts?select=id,email,role,permissions,is_active,passkey_credential_id,passkey_public_key,passkey_counter,passkey_transports&id=eq."+encodeURIComponent(saved.kind.slice(6))+"&limit=1");
   const admin=rows?.[0];if(!admin||!admin.is_active||admin.email!==email||!admin.passkey_credential_id)return json(res,401,{error:"Passkey sign-in could not be verified."});
   const verification=await verifyAuthenticationResponse({response:req.body.response,expectedChallenge:saved.challenge,expectedOrigin:origin,expectedRPID:rpID,credential:{id:admin.passkey_credential_id,publicKey:Buffer.from(admin.passkey_public_key,"base64"),counter:Number(admin.passkey_counter||0),transports:admin.passkey_transports||[]},requireUserVerification:true});
   if(!verification.verified)return json(res,401,{error:"Fingerprint or face verification failed."});
   await supabase("admin_accounts?id=eq."+encodeURIComponent(admin.id),{method:"PATCH",body:JSON.stringify({passkey_counter:verification.authenticationInfo.newCounter})});
   setCookie(res,issueCookie(admin));clearChallenge(res);return json(res,200,{ok:true,email:admin.email,role:admin.role,permissions:admin.permissions||[]});
  }
  return json(res,400,{error:"Unknown passkey action."});
 }catch(e){return json(res,500,{error:e.message||"Passkey operation failed."})}
}
module.exports=handle;
