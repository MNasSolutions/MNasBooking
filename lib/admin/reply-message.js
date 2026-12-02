const {authorize,json,supabase}=require("../admin-auth");
const {sendEmail}=require("../notifications");
const esc=v=>String(v??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
module.exports=async(req,res)=>{
  if(req.method!=="POST")return json(res,405,{error:"Method not allowed."});
  const a=await authorize(req,"inbox_manage");
  if(a.error)return json(res,a.status,{error:a.error});
  const id=req.body?.id,reply=String(req.body?.reply||"").trim();
  if(!Number.isInteger(Number(id))||Number(id)<1||!reply||reply.length>10000)return json(res,400,{error:"Enter a valid message ID and reply (maximum 10,000 characters)."});
  try{
    const rows=await supabase("contact_messages?id=eq."+encodeURIComponent(id)+"&select=id,name,email,subject,message&limit=1");
    const m=rows?.[0];
    if(!m)return json(res,404,{error:"Customer message not found."});
    if(!m.email)return json(res,400,{error:"This customer message has no email address."});

    // Save the admin reply first so it remains visible in the dashboard even if email delivery fails.
    const saved=await supabase("contact_messages?id=eq."+encodeURIComponent(id),{
      method:"PATCH",
      headers:{Prefer:"return=representation"},
      body:JSON.stringify({admin_reply:reply,replied_at:new Date().toISOString(),reply_status:"sending"})
    });
    if(!saved?.length)return json(res,500,{error:"The reply could not be saved in the inbox."});

    const subject="Re: "+(m.subject||"Your enquiry to M Nas Booking");
    const text="Hello "+m.name+",\n\n"+reply+"\n\nRegards,\nM Nas Solutions";
    const html="<p>Hello "+esc(m.name)+",</p><p>"+esc(reply).replace(/\n/g,"<br>")+"</p><p>Regards,<br><b>M Nas Solutions</b></p>";
    try{
      const delivery=await sendEmail({to:m.email,subject,text,html});
      if(!delivery.sent)throw new Error("Email provider is not configured. Configure Resend or Gmail SMTP.");
      const updated=await supabase("contact_messages?id=eq."+encodeURIComponent(id),{
        method:"PATCH",
        headers:{Prefer:"return=representation"},
        body:JSON.stringify({reply_status:"sent"})
      });
      return json(res,200,{ok:true,delivery,message:updated?.[0]||saved[0]});
    }catch(deliveryError){
      await supabase("contact_messages?id=eq."+encodeURIComponent(id),{
        method:"PATCH",
        body:JSON.stringify({reply_status:"failed"})
      });
      return json(res,502,{ok:false,saved:true,error:"Your reply is saved in the dashboard, but the email was not sent: "+(deliveryError.message||"Email delivery failed.")});
    }
  }catch(e){
    return json(res,500,{error:e.message||"Could not save the reply. Check the dashboard and database settings."});
  }
};