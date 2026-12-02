const { json, supabase } = require("../lib/admin-auth");
const {notifyOwnerOfEnquiry}=require("../lib/notifications");
module.exports = async (req,res)=>{
  if(req.method!=="POST")return json(res,405,{status:"error",message:"Method not allowed."});
  try{
    const b=req.body||{},name=String(b.name||"").trim(),email=String(b.email||"").trim().toLowerCase(),subject=String(b.subject||"General enquiry").trim(),message=String(b.message||"").trim();
    if(!name||!email||!message)return json(res,400,{status:"error",message:"Please enter your name, a valid email and your message."});
    if(name.length>255||email.length>255||subject.length>255||message.length>10000||!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))return json(res,400,{status:"error",message:"Please check the information you entered."});
    await supabase("contact_messages",{method:"POST",headers:{Prefer:"return=minimal"},body:JSON.stringify({name,email,subject,message})});
    const notifications=await notifyOwnerOfEnquiry({name,email,subject,message});
    if(!notifications.email?.sent||!notifications.whatsapp?.sent)console.warn("M Nas enquiry notification status:",JSON.stringify(notifications));
    return json(res,201,{status:"success",message:"Thank you, "+name+"! Your enquiry has been sent to M Nas Solutions."});
  }catch(error){return json(res,500,{status:"error",message:error.message||"Your message could not be saved. Please try again."})}
};