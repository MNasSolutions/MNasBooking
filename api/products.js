const {json,supabase}=require("../lib/admin-auth");
module.exports=async(req,res)=>{
 if(req.method!=="GET")return json(res,405,{error:"Method not allowed."});
 try{const products=await supabase("products?select=id,name,category,description,price,image_url,video_url&is_published=eq.true&order=sort_order.asc,created_at.desc");return json(res,200,{products:products||[]})}
 catch(e){return json(res,500,{error:"Products are temporarily unavailable."})}
};
