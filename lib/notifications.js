const DEFAULT_OWNER_EMAIL="mnassolutions007@gmail.com";
const DEFAULT_OWNER_WHATSAPP="2347069036157";
async function sendEmail({to,subject,html,text}) {
  const key=process.env.RESEND_API_KEY,from=process.env.RESEND_FROM_EMAIL;
  if(key&&from){
    const r=await fetch("https://api.resend.com/emails",{method:"POST",headers:{Authorization:"Bearer "+key,"Content-Type":"application/json"},body:JSON.stringify({from,to,subject,html,text})});
    const data=await r.json().catch(()=>({}));
    if(!r.ok)throw new Error("Email delivery failed ("+r.status+"): "+(data.message||"Resend error"));
    return {sent:true,id:data.id,provider:"resend"};
  }
  if(process.env.GMAIL_USER&&process.env.GMAIL_APP_PASSWORD){
    const nodemailer=require("nodemailer");
    const transporter=nodemailer.createTransport({service:"gmail",auth:{user:process.env.GMAIL_USER,pass:process.env.GMAIL_APP_PASSWORD}});
    const info=await transporter.sendMail({from:"M Nas Booking <"+process.env.GMAIL_USER+">",to,subject,text,html});
    return {sent:true,id:info.messageId,provider:"gmail"};
  }
  return {sent:false,reason:"Email provider is not configured."};
  const r=await fetch("https://api.resend.com/emails",{method:"POST",headers:{Authorization:"Bearer "+key,"Content-Type":"application/json"},body:JSON.stringify({from,to,subject,html,text})});
  const data=await r.json().catch(()=>({}));
  if(!r.ok)throw new Error("Email delivery failed ("+r.status+"): "+(data.message||"Resend error"));
  return {sent:true,id:data.id};
}
async function sendWhatsAppTemplate({name,subject,message}) {
  const token=process.env.WHATSAPP_ACCESS_TOKEN,phoneId=process.env.WHATSAPP_PHONE_NUMBER_ID,template=process.env.WHATSAPP_TEMPLATE_NAME;
  if(!token||!phoneId||!template)return {sent:false,reason:"WhatsApp Cloud API is not configured."};
  const lang=process.env.WHATSAPP_TEMPLATE_LANG||"en";
  const params=[name||"Customer",subject||"Customer enquiry",String(message||"").slice(0,900)];
  const r=await fetch("https://graph.facebook.com/"+(process.env.WHATSAPP_GRAPH_API_VERSION||"v26.0")+"/"+encodeURIComponent(phoneId)+"/messages",{method:"POST",headers:{Authorization:"Bearer "+token,"Content-Type":"application/json"},body:JSON.stringify({messaging_product:"whatsapp",to:process.env.OWNER_WHATSAPP_NUMBER||DEFAULT_OWNER_WHATSAPP,type:"template",template:{name:template,language:{code:lang},components:[{type:"body",parameters:params.map(text=>({type:"text",text}))}]}})});
  const data=await r.json().catch(()=>({}));
  if(!r.ok)throw new Error("WhatsApp notification failed ("+r.status+"): "+(data.error?.message||"Meta API error"));
  return {sent:true,id:data.messages?.[0]?.id};
}
async function notifyOwnerOfEnquiry({name,email,subject,message}) {
  const results={};
  try{results.email=await sendEmail({to:process.env.OWNER_NOTIFICATION_EMAIL||DEFAULT_OWNER_EMAIL,subject:"New M Nas Booking enquiry: "+(subject||"Customer enquiry"),text:"New customer enquiry\n\nName: "+name+"\nEmail: "+email+"\nSubject: "+subject+"\n\n"+message,html:"<h2>New customer enquiry</h2><p><b>Name:</b> "+escapeHtml(name)+"</p><p><b>Email:</b> "+escapeHtml(email)+"</p><p><b>Subject:</b> "+escapeHtml(subject)+"</p><p>"+escapeHtml(message).replace(/\\n/g,"<br>")+"</p>"});}catch(e){results.email={sent:false,error:e.message};}
  try{results.whatsapp=await sendWhatsAppTemplate({name,subject,message});}catch(e){results.whatsapp={sent:false,error:e.message};}
  return results;
}
function escapeHtml(v){return String(v??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));}
module.exports={sendEmail,sendWhatsAppTemplate,notifyOwnerOfEnquiry};
