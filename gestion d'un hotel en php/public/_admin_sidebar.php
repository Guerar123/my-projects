<?php
declare(strict_types=1);

function isActive(string $page): string {
  $current = basename($_SERVER['PHP_SELF']); // ex: admin_analytics.php
  return $current === $page ? 'active' : '';
}
?>

<style>
  .sidebar{
    width:260px; min-height:100vh;
    background:#0b1220; padding:18px 14px;
    border-right:1px solid rgba(255,255,255,.08);
    position:sticky; top:0;
  }
  .nav-title{color:#a8b7d6;font-weight:800;font-size:12px;letter-spacing:.6px;margin:8px 10px 14px;text-transform:uppercase}
  .nav a{
    display:flex; align-items:center; gap:12px;
    padding:12px 12px; border-radius:14px;
    color:#cfe0ff; text-decoration:none;
    margin:6px 6px;
    border:1px solid transparent;
  }
  .nav a:hover{
    background:rgba(255,255,255,.06);
    border-color:rgba(255,255,255,.10);
  }
  .nav a.active{
    background:rgba(64,149,255,.16);
    border-color:rgba(64,149,255,.35);
    color:#ffffff;
  }
  .ico{width:22px;height:22px;display:grid;place-items:center;opacity:.95}
</style>

<aside class="sidebar">
  <div class="nav-title">Menu</div>

  <nav class="nav">
    <a class="<?= isActive('admin_analytics.php') ?>" href="admin_analytics.php">
      <span class="ico">📈</span> <span>Analytics</span>
    </a>

    <a class="<?= isActive('admin_reviews.php') ?>" href="admin_reviews.php">
      <span class="ico">⭐</span> <span>Reviews</span>
    </a>

    <a class="<?= isActive('admin_settings.php') ?>" href="admin_settings.php">
      <span class="ico">⚙️</span> <span>Settings</span>
    </a>
  </nav>
</aside>
