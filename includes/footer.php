<?php $me = current_user(); $activeTab = $activeTab ?? ''; ?>
</main>

<?php if ($me): ?>
<nav class="bottom-nav" aria-label="Main">
  <a href="index.php" class="<?= $activeTab === 'tasks' ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 6l1 1 2-2M4 12l1 1 2-2M4 18l1 1 2-2"/></svg>
    <span>Tasks</span>
  </a>
  <?php if ($me['role_code'] === 'admin'): ?>
  <a href="task_form.php" class="nav-add <?= $activeTab === 'new' ? 'active' : '' ?>" aria-label="New task">
    <span class="nav-add-btn"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></span>
    <span>New</span>
  </a>
  <a href="users.php" class="<?= $activeTab === 'users' ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5"/><path d="M16 4.6a3.5 3.5 0 010 6.8M18.5 14.8c1.6.8 2.6 2.5 3 5.2"/></svg>
    <span>Team</span>
  </a>
  <?php endif; ?>
  <a href="profile.php" class="<?= $activeTab === 'me' ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4.4 4.2-6.5 8-6.5s7 2.1 8 6.5"/></svg>
    <span>Me</span>
  </a>
</nav>
<?php endif; ?>

<script src="assets/app.js?v=1"></script>
</body>
</html>
