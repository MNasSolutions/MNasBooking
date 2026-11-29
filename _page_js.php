<?php /* Shared page-bottom JS — include just before </body> on every admin page */ ?>
<script src="admin_script.js"></script>
<script>
(function(){
  'use strict';
  var sidebar  = document.getElementById('appSidebar');
  var backdrop = document.getElementById('sidebarBackdrop');
  var toggle   = document.getElementById('menuToggleBtn');

  function open()  { if(sidebar)  sidebar.classList.add('open');     if(backdrop) backdrop.classList.add('show');    document.body.style.overflow='hidden'; }
  function close() { if(sidebar)  sidebar.classList.remove('open');  if(backdrop) backdrop.classList.remove('show'); document.body.style.overflow=''; }

  if(toggle)   toggle.addEventListener('click', open);
  if(backdrop) backdrop.addEventListener('click', close);
  document.addEventListener('keydown', function(e){ if(e.key==='Escape') close(); });
})();
</script>
