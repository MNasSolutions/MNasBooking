const {authorize,json,supabase,hashPassword}=require("../admin-auth");
module.exports=async(req,res)=>{
 const auth=await authorize(req,"admins_manage");if(auth.error)return json(res,auth.status,{error:auth.error});
 const me=auth.admin;
 try{
  if(req.method==="GET"){const rows=await supabase("admin_accounts?select=id,email,role,permissions,is_active,created_at&order=created_at.asc");return json(res,200,{admins:rows||[]})}
  if(req.method==="POST"){
   const email=String(req.body?.email||"").trim().toLowerCase(),password=String(req.body?.password||""),role=String(req.body?.role||"admin"),permissions=Array.from(new Set(["dashboard",...(Array.isArray(req.body?.permissions)?req.body.permissions:[])]));
   if(!/^\S+@\S+\.\S+$/.test(email))return json(res,400,{error:"Enter a valid email address."});
   if(password.length<12)return json(res,400,{error:"Use a password with at least 12 characters."});
   if(role!=="admin")return json(res,400,{error:"Only the Super Admin can hold the Super Admin role."});
   const allowed=["dashboard","bookings_view","bookings_manage","inbox_view","inbox_manage","website_manage","services_manage"];
   if(permissions.some(p=>!allowed.includes(p)))return json(res,400,{error:"Invalid permission selected."});
   const password_hash=await hashPassword(password);
   const rows=await supabase("admin_accounts?select=id,email,role,permissions,is_active,created_at",{method:"POST",headers:{Prefer:"return=representation"},body:JSON.stringify({email,password_hash,role,permissions,is_active:true})});
   return json(res,201,{ok:true,admin:rows?.[0]});
  }
  if(req.method==="PATCH"){
   const id=String(req.body?.id||"");if(!id)return json(res,400,{error:"Administrator ID is required."});
   const target=(await supabase("admin_accounts?select=id,role,email&id=eq."+encodeURIComponent(id)+"&limit=1"))?.[0];
   if(!target)return json(res,404,{error:"Administrator not found."});
   if(target.role==="super_admin")return json(res,403,{error:"The Super Admin account cannot be changed here."});
   const allowed=["dashboard","bookings_view","bookings_manage","inbox_view","inbox_manage","website_manage","services_manage"];
   const permissions=Array.from(new Set(["dashboard",...(Array.isArray(req.body?.permissions)?req.body.permissions:[])]));
   if(permissions.some(p=>!allowed.includes(p)))return json(res,400,{error:"Invalid permission selected."});
   const patch={permissions,is_active:req.body?.is_active!==false};
   if(req.body?.password){if(String(req.body.password).length<12)return json(res,400,{error:"New password must be at least 12 characters."});patch.password_hash=await hashPassword(req.body.password)}
   if(req.body?.email){const email=String(req.body.email).trim().toLowerCase();if(!/^\S+@\S+\.\S+$/.test(email))return json(res,400,{error:"Enter a valid email address."});patch.email=email}
   const rows=await supabase("admin_accounts?id=eq."+encodeURIComponent(id)+"&select=id,email,role,permissions,is_active",{method:"PATCH",headers:{Prefer:"return=representation"},body:JSON.stringify(patch)});
   return json(res,200,{ok:true,admin:rows?.[0]});
  }
  if(req.method==="DELETE"){
   const id=String(req.body?.id||"");if(!id||id===me.id)return json(res,400,{error:"You cannot remove your own account."});
   const target=(await supabase("admin_accounts?select=id,role&id=eq."+encodeURIComponent(id)+"&limit=1"))?.[0];
   if(!target)return json(res,404,{error:"Administrator not found."});
   if(target.role==="super_admin")return json(res,403,{error:"The Super Admin account is protected."});
   await supabase("admin_accounts?id=eq."+encodeURIComponent(id),{method:"DELETE"});return json(res,200,{ok:true});
  }
  return json(res,405,{error:"Method not allowed."});
 }catch(e){return json(res,500,{error:e.message||"Administrator management failed."})}
};
