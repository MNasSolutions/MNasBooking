const {authorize,json,supabase}=require("../admin-auth");
const crypto=require("crypto");
const bucket="product-media";
const maxImage=8*1024*1024,maxVideo=30*1024*1024;
const types={"image/jpeg":"jpg","image/png":"png","image/webp":"webp","image/gif":"gif","video/mp4":"mp4","video/webm":"webm"};
const base=()=>String(process.env.SUPABASE_URL||"").replace(/\/$/,"");
async function storage(path,options={}){const url=base()+"/storage/v1/"+path;const key=process.env.SUPABASE_SERVICE_ROLE_KEY;const r=await fetch(url,{...options,headers:{apikey:key,Authorization:"Bearer "+key,"Content-Type":"application/json",...(options.headers||{})}});const raw=await r.text();let data={};try{data=raw?JSON.parse(raw):{}}catch{}if(!r.ok)throw new Error("Supabase Storage request failed ("+r.status+"): "+raw.slice(0,220));return data}
module.exports=async(req,res)=>{
 const auth=await authorize(req,"website_manage");if(auth.error)return json(res,auth.status,{error:auth.error});
 try{
  if(req.method==="GET"){const products=await supabase("products?select=*&order=sort_order.asc,created_at.desc");return json(res,200,{products:products||[]})}
  const v=req.body||{};
  if(req.method==="POST"&&v.action==="sign-upload"){
   const type=String(v.content_type||""),size=Number(v.size||0),ext=types[type];
   if(!ext)return json(res,400,{error:"Choose a supported JPG, PNG, WEBP, GIF, MP4 or WEBM file."});
   if(!Number.isFinite(size)||size<1||size>(type.startsWith("image/")?maxImage:maxVideo))return json(res,400,{error:type.startsWith("image/")?"Images must be 8 MB or smaller.":"Videos must be 30 MB or smaller."});
   const path=Date.now()+"-"+crypto.randomUUID()+"."+ext;
   const signed=await storage("object/upload/sign/"+bucket+"/"+path,{method:"POST",body:"{}"});
   let signedUrl=signed.url||signed.signedURL||"";if(signedUrl.startsWith("/"))signedUrl=base()+"/storage/v1"+signedUrl;
   if(!signedUrl)throw new Error("Supabase did not return a signed upload URL.");
   return json(res,200,{signed_url:signedUrl,path,public_url:base()+"/storage/v1/object/public/"+bucket+"/"+path});
  }
  if(req.method==="PUT"||req.method==="PATCH"){
   const edit=req.method==="PATCH",id=String(v.id||"");
   const body={name:String(v.name||"").trim(),category:String(v.category||"Other Products").trim(),description:String(v.description||"").trim(),price:String(v.price||"").trim()||null,is_published:!!v.is_published,updated_at:new Date().toISOString()};
   if(edit&&!id){if(typeof v.is_published!=="boolean")return json(res,400,{error:"Product ID is required."});}
   if(!edit&&(!body.name||body.name.length>120))return json(res,400,{error:"Enter a product name (maximum 120 characters)."});
   if(!edit||body.name){if(body.name){}else delete body.name}
   if(v.image_url){body.image_url=String(v.image_url);body.image_path=String(v.image_path||"")}
   if(v.video_url){body.video_url=String(v.video_url);body.video_path=String(v.video_path||"")}
   if(edit&&Object.keys(v).length===2&&typeof v.is_published==="boolean"){const rows=await supabase("products?id=eq."+encodeURIComponent(id)+"&select=id,name,is_published",{method:"PATCH",headers:{Prefer:"return=representation"},body:JSON.stringify({is_published:v.is_published,updated_at:new Date().toISOString()})});if(!rows?.length)return json(res,404,{error:"Product not found."});return json(res,200,{ok:true,product:rows[0]})}
   const rows=await supabase("products"+(edit?"?id=eq."+encodeURIComponent(id)+"&select=*":"?select=*"),{method:edit?"PATCH":"POST",headers:{Prefer:"return=representation"},body:JSON.stringify(body)});
   if(edit&&!rows?.length)return json(res,404,{error:"Product not found."});
   return json(res,edit?200:201,{ok:true,product:rows?.[0]});
  }
  if(req.method==="DELETE"){
   const id=String(v.id||"");if(!id)return json(res,400,{error:"Product ID is required."});
   const rows=await supabase("products?select=image_path,video_path&id=eq."+encodeURIComponent(id)+"&limit=1");
   if(!rows?.length)return json(res,404,{error:"Product not found."});
   const paths=[rows[0].image_path,rows[0].video_path].filter(Boolean);
   if(paths.length)await storage("object/"+bucket,{method:"DELETE",body:JSON.stringify({prefixes:paths})});
   await supabase("products?id=eq."+encodeURIComponent(id),{method:"DELETE"});
   return json(res,200,{ok:true});
  }
  return json(res,405,{error:"Method not allowed."});
 }catch(e){return json(res,500,{error:e.message||"Could not manage products."})}
};
