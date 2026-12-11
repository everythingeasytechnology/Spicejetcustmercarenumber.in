<?php
if (!isset($pageTitle)) {
    http_response_code(404);
    exit;
}
?>
  </main>
</div>
<script>
  const menuButton = document.querySelector('.menu-button');
  menuButton.addEventListener('click', () => {
    const open = document.body.classList.toggle('sidebar-open');
    menuButton.setAttribute('aria-expanded', String(open));
  });
</script>
</body>
</html>
