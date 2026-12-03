(function(){
 const $=id=>document.getElementById(id);
 const permissionItems=[
  ["dashboard","Access dashboard","See the admin overview and summary."],
  ["bookings_view","View bookings","Read customer appointments and booking details."],
  ["bookings_manage","Manage bookings","Change booking status, contact customers and manage appointments."],
  ["inbox_view","Read customer inbox","View customer enquiries and messages."],
  ["inbox_manage","Manage customer inbox","Mark enquiries complete, delete messages and email replies."],
  ["website_manage","Edit website and products","Change website content, contact details and product media."],
  ["services_manage","Manage services","Add, edit and remove the services shown on the website."]
 ];
 const presets={
  "Dashboard only":["dashboard"],
  "Booking staff":["dashboard","bookings_view","bookings_manage"],
  "Customer support":["dashboard","inbox_view","inbox_manage"],
  "Website manager":["dashboard","website_manage","services_manage"],
  "Full administrator":["dashboard","bookings_view","bookings_manage","inbox_view","inbox_manage","website_manage","services_manage"]
 };
 async function api(url,options={}){const r=await fetch(url,{credentials:"same-origin",...options,headers:{"Content-Type":"application/json",...(options.headers||{})}});let d={};try{d=await r.json()}catch{}if(!r.ok)throw new Error(d.error||"Request failed ("+r.status+")");return d}
 function message(t,bad=false){const e=$("appError");if(e){e.textContent=t;e.style.color=bad?"#ef7777":"#16a37a"}}
 function esc(v){return String(v??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]))}
 function permissionSummary(values){const names=permissionItems.filter(x=>values.includes(x[0])).map(x=>x[1]);return names.length?names.join(", "):"Dashboard access only"}
 function ensureEditor(){
  if($("adminEditor"))return;
  const wrap=document.createElement("div");wrap.id="adminEditor";wrap.className="admin-editor-backdrop hidden";
  wrap.innerHTML='<section class="admin-editor" role="dialog" aria-modal="true" aria-labelledby="adminEditorTitle"><div class="admin-editor-head"><div><span class="admin-editor-kicker">ACCESS CONTROL</span><h2 id="adminEditorTitle">Edit administrator</h2><p>Choose exactly what this staff member can access.</p></div><button type="button" class="admin-editor-close" data-close-editor aria-label="Close">×</button></div><form id="adminEditForm"><input type="hidden" id="editAdminId"><label class="admin-editor-field">Administrator email<input id="editAdminEmail" type="email" required></label><label class="admin-editor-field">Reset password <span>(optional)</span><input id="editAdminPassword" type="password" minlength="12" autocomplete="new-password" placeholder="Leave blank to keep the current password"><small>Use at least 12 characters if changing it.</small></label><div class="admin-role-presets"><label class="admin-editor-field">Permission preset<select id="adminRolePreset"><option value="">Choose a preset…</option>'+Object.keys(presets).map(x=>'<option>'+x+'</option>').join("")+'</select></label><p>Presets are starting points. You can still customise each permission below.</p></div><div class="admin-permission-heading"><h3>Permissions</h3><span id="permissionCount">1 selected</span></div><div id="adminEditPermissions" class="admin-edit-permissions"></div><div class="admin-editor-actions"><button type="button" class="secondary" data-close-editor>Cancel</button><button type="submit" class="primary" id="saveAdminChanges">Save changes</button></div><p class="admin-editor-note">The Super Admin account is protected and cannot be edited or removed here.</p></form></section>';
  document.body.appendChild(wrap);
  wrap.addEventListener("click",e=>{if(e.target===wrap||e.target.closest("[data-close-editor]"))closeEditor()});
  $("adminRolePreset").addEventListener("change",e=>{const p=presets[e.target.value];if(p)renderPermissionChecks(p)});
  $("adminEditPermissions").addEventListener("change",updatePermissionCount);
  $("adminEditForm").addEventListener("submit",saveEdit);
  document.addEventListener("keydown",e=>{if(e.key==="Escape")closeEditor()});
 }
 function renderPermissionChecks(selected){
  $("adminEditPermissions").innerHTML=permissionItems.map(([key,title,desc])=>'<label class="admin-permission-option"><input type="checkbox" name="editPermission" value="'+key+'" '+(selected.includes(key)?"checked":"")+' '+(key==="dashboard"?"disabled":"")+'><span><b>'+title+'</b><small>'+desc+'</small></span></label>').join("");
  updatePermissionCount();
 }
 function updatePermissionCount(){const n=document.querySelectorAll('input[name="editPermission"]:checked').length;$("permissionCount").textContent=n+" selected";}
 function closeEditor(){$("adminEditor")?.classList.add("hidden")}
 async function load(){const a=await api("/api/admin/account");$("myNewEmail").placeholder="Current: "+a.email+" — leave blank to keep";$("adminManagementPanel").classList.toggle("hidden",a.role!=="super_admin");$("adminsListPanel").classList.toggle("hidden",a.role!=="super_admin");if(a.role==="super_admin"){const d=await api("/api/admin/accounts");render(d.admins||[])}}
 function render(items){$("adminRows").innerHTML=items.length?items.map(a=>'<tr><td><b>'+esc(a.email)+'</b><div class="admin-access-summary">'+esc(permissionSummary(a.permissions||[]))+'</div></td><td>'+esc(a.role)+'</td><td><span class="admin-account-status '+(a.is_active?"active":"disabled")+'">'+(a.is_active?"Active":"Disabled")+'</span></td><td>'+(a.role==="super_admin"?"Protected":'<div class="admin-row-actions"><button class="secondary" data-admin-edit="'+esc(a.id)+'">Edit access</button><button class="secondary" data-admin-toggle="'+esc(a.id)+'">'+(a.is_active?"Disable":"Enable")+'</button><button class="secondary danger" data-admin-delete="'+esc(a.id)+'">Remove</button></div>')+'</td></tr>').join(""):'<tr><td colspan="4">No administrator accounts.</td></tr>'}
 async function editAdmin(id){const d=await api("/api/admin/accounts");const a=(d.admins||[]).find(x=>String(x.id)===String(id));if(!a)return;ensureEditor();$("editAdminId").value=a.id;$("editAdminEmail").value=a.email;$("editAdminPassword").value="";$("adminRolePreset").value="";renderPermissionChecks(["dashboard",...(a.permissions||[])]);$("adminEditor").classList.remove("hidden");$("editAdminEmail").focus()}
 async function saveEdit(e){e.preventDefault();const permissions=Array.from(document.querySelectorAll('input[name="editPermission"]:checked')).map(x=>x.value);const body={id:$("editAdminId").value,email:$("editAdminEmail").value.trim(),permissions};if($("editAdminPassword").value)body.password=$("editAdminPassword").value;const b=$("saveAdminChanges");b.disabled=true;b.textContent="Saving…";try{await api("/api/admin/accounts",{method:"PATCH",body:JSON.stringify(body)});closeEditor();await load();message("Administrator access updated successfully.")}catch(err){message(err.message,true)}finally{b.disabled=false;b.textContent="Save changes"}}
 $("myAccountForm").addEventListener("submit",async e=>{e.preventDefault();const body={current_password:$("myCurrentPassword").value};if($("myNewEmail").value.trim())body.email=$("myNewEmail").value.trim();if($("myNewPassword").value)body.new_password=$("myNewPassword").value;try{const d=await api("/api/admin/account",{method:"PATCH",body:JSON.stringify(body)});$("myCurrentPassword").value="";$("myNewPassword").value="";$("myNewEmail").value="";message("Login details updated. Your current session remains active.")}catch(err){message(err.message,true)}});
 $("addAdminForm").addEventListener("submit",async e=>{e.preventDefault();const permissions=Array.from(document.querySelectorAll('input[name="newPermission"]:checked')).map(x=>x.value);const b=e.submitter;b.disabled=true;try{await api("/api/admin/accounts",{method:"POST",body:JSON.stringify({email:$("newAdminEmail").value,password:$("newAdminPassword").value,permissions})});$("addAdminForm").reset();await load();message("Administrator created successfully.")}catch(err){message(err.message,true)}finally{b.disabled=false}});
 $("refreshAdmins").addEventListener("click",()=>load().catch(e=>message(e.message,true)));
 $("adminRows").addEventListener("click",async e=>{const b=e.target.closest("[data-admin-edit],[data-admin-toggle],[data-admin-delete]");if(!b)return;const id=b.dataset.adminEdit||b.dataset.adminToggle||b.dataset.adminDelete;try{if(b.dataset.adminEdit){await editAdmin(id);return}else if(b.dataset.adminToggle){const d=await api("/api/admin/accounts");const a=(d.admins||[]).find(x=>String(x.id)===id);if(!a)return;await api("/api/admin/accounts",{method:"PATCH",body:JSON.stringify({id,is_active:!a.is_active,permissions:a.permissions||[]})})}else{if(!confirm("Permanently remove this administrator? This cannot be undone."))return;await api("/api/admin/accounts",{method:"DELETE",body:JSON.stringify({id})})}await load();message("Administrator account updated.")}catch(err){message(err.message,true)}});
 $("messageList").addEventListener("click",async e=>{const b=e.target.closest("[data-message-status]");if(!b)return;try{await api("/api/admin/update-message",{method:"PATCH",body:JSON.stringify({id:Number(b.dataset.messageStatus),status:b.dataset.status})});if(window.loadAccountPage)await load();if(window.load)await window.load();message("Inbox status updated.")}catch(err){message(err.message,true)}});
 window.loadAccountPage=()=>load().catch(e=>message(e.message,true));
})();