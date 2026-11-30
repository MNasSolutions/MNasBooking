const { verify, json, supabase } = require("./_auth");
module.exports = async (req, res) => {
  if (!verify(req)) return json(res, 401, { error: "Please sign in again." });
  try {
    if (req.method === "GET") return json(res, 200, { services: await supabase("site_services?select=id,name,icon,description,features,in_booking&order=id.asc") || [] });
    if (req.method === "POST" || req.method === "PATCH") {
      const v=req.body||{}, editing=req.method==="PATCH";
      if ((editing && !Number.isInteger(Number(v.id))) || !String(v.name||"").trim() || !String(v.description||"").trim()) return json(res,400,{error:"Valid service name and description are required."});
      const payload={name:String(v.name).trim(),icon:String(v.icon||"fas fa-microchip").trim(),description:String(v.description).trim(),features:String(v.features||""),in_booking:v.in_booking?1:0};
      const rows=await supabase("site_services"+(editing?"?id=eq."+encodeURIComponent(v.id)+"&select=id,name,icon,description,features,in_booking":"?select=id,name,icon,description,features,in_booking"),{method:editing?"PATCH":"POST",headers:{Prefer:"return=representation"},body:JSON.stringify(payload)});
      if(editing&&(!rows||!rows.length))return json(res,404,{error:"Service not found."});
      return json(res,editing?200:201,{ok:true,service:rows&&rows[0]});
    }
    if(req.method==="DELETE"){
      const id=req.body&&req.body.id;if(!Number.isInteger(Number(id)))return json(res,400,{error:"A valid service ID is required."});
      await supabase("site_services?id=eq."+encodeURIComponent(id),{method:"DELETE"});return json(res,200,{ok:true});
    }
    return json(res,405,{error:"Method not allowed."});
  } catch(error){return json(res,500,{error:error.message||"Could not manage services."});}
};