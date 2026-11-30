const {currentAdmin,json}=require("../admin-auth");
module.exports=async(req,res)=>{if(req.method!=="GET")return json(res,405,{error:"Method not allowed."});try{const a=await currentAdmin(req);return a?json(res,200,{authenticated:true,email:a.email,role:a.role,permissions:a.permissions||[]}):json(res,401,{authenticated:false})}catch(e){return json(res,500,{error:e.message})}};
