const {issueCookie,setCookie,json,supabase,hashPassword,checkPassword}=require("../admin-auth");
module.exports=async(req,res)=>{
 if(req.method!=="POST")return json(res,405,{error:"Method not allowed."});
 const email=String(req.body?.email||"").trim().toLowerCase(),password=String(req.body?.password||"");
 if(!process.env.ADMIN_SESSION_SECRET)return json(res,503,{error:"ADMIN_SESSION_SECRET is missing from Vercel Environment Variables."});
 if(!email||!password)return json(res,400,{error:"Enter your email and password."});
 try{
  let rows=await supabase("admin_accounts?select=id,email,password_hash,role,permissions,is_active&email=eq."+encodeURIComponent(email)+"&limit=1");
  let a=rows&&rows[0];
  if(a){if(!a.is_active||!await checkPassword(password,a.password_hash))return json(res,401,{error:"Email or password is incorrect."})}
  else{
   const existing=await supabase("admin_accounts?select=id&limit=1");
   if(existing&&existing.length)return json(res,401,{error:"Email or password is incorrect."});
   const rootEmail=String(process.env.ADMIN_EMAIL||"").trim().toLowerCase(),rootPassword=process.env.ADMIN_PASSWORD||"";
   if(email!==rootEmail||password!==rootPassword||!rootEmail||!rootPassword||!process.env.ADMIN_SESSION_SECRET)return json(res,401,{error:"Email or password is incorrect."});
   const password_hash=await hashPassword(password);
   const made=await supabase("admin_accounts?select=id,email,role,permissions,is_active",{method:"POST",headers:{Prefer:"return=representation"},body:JSON.stringify({email,password_hash,role:"super_admin",permissions:[],is_active:true})});
   a=made&&made[0];if(!a)throw new Error("Could not create the initial Super Admin account. Check the database migration.");
  }
  setCookie(res,issueCookie(a));return json(res,200,{ok:true,email:a.email,role:a.role});
 }catch(e){return json(res,500,{error:e.message||"Could not sign in."})}
};
