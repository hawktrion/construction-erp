 <!--begin::Sidebar-->
      <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <!--begin::Sidebar Brand-->
        <div class="sidebar-brand">
          <!--begin::Brand Link-->
          <a href="<?= site_url('dashboard') ?>" class="brand-link">
            <!--begin::Brand Image-->
            <img
              src="<?= base_url('assets/img/AdminLTELogo.png') ?>"
              alt="AdminLTE Logo"
              class="brand-image opacity-75 shadow"
            />
            <!--end::Brand Image-->
            <!--begin::Brand Text-->
            <span class="brand-text fw-light">Construction ERP</span>
            <!--end::Brand Text-->
          </a>
          <!--end::Brand Link-->
        </div>
       
        <!--end::Sidebar Search-->
        <!--begin::Sidebar Wrapper-->
        <div class="sidebar-wrapper">
          <nav class="mt-2" aria-label="Main navigation">
            <!--begin::Sidebar Menu-->
            <ul
              class="nav sidebar-menu flex-column"
              data-lte-toggle="treeview"
              data-accordion="false"
              id="navigation"
            >
             
              <li class="nav-item">
                <a href="<?= site_url('dashboard') ?>" class="nav-link">
                  <i class="nav-icon bi bi-speedometer"></i><p>Dashboard</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="<?= site_url('projects') ?>" class="nav-link"><i class="nav-icon bi bi-building"></i><p>Projects</p></a>
              </li>
              <li class="nav-item">
                <a href="<?= site_url('sites') ?>" class="nav-link"><i class="nav-icon bi bi-geo-alt"></i><p>Sites</p></a>
              </li>
              <li class="nav-item">
                <a href="<?= site_url('bills') ?>" class="nav-link"><i class="nav-icon bi bi-receipt"></i><p>Bills</p></a>
              </li>
              <li class="nav-item">
                <a href="<?= site_url('expenses') ?>" class="nav-link"><i class="nav-icon bi bi-cash-stack"></i><p>Expenses</p></a>
              </li>
              <li class="nav-item"><a href="<?= site_url('clients') ?>" class="nav-link"><i class="nav-icon bi bi-person-badge"></i><p>Clients</p></a></li>
              <li class="nav-item"><a href="<?= site_url('vendors') ?>" class="nav-link"><i class="nav-icon bi bi-truck"></i><p>Vendors</p></a></li>
              <?php if (session()->get('role') === 'Admin'): ?><li class="nav-item"><a href="<?= site_url('users') ?>" class="nav-link"><i class="nav-icon bi bi-person-gear"></i><p>Users</p></a></li><?php endif ?>
              <?php if (session()->get('role') === 'Admin'): ?><li class="nav-item"><a href="<?= site_url('settings') ?>" class="nav-link"><i class="nav-icon bi bi-sliders"></i><p>Settings</p></a></li><?php endif ?>
              <li class="nav-item"><a href="<?= site_url('profile') ?>" class="nav-link"><i class="nav-icon bi bi-person-circle"></i><p>Profile</p></a></li>
              <li class="nav-item">
                <a href="<?= site_url('logout') ?>" class="nav-link"><i class="nav-icon bi bi-box-arrow-right"></i><p>Logout</p></a>
              </li>
             
            </ul>
           
          </nav>
        </div>
        <!--end::Sidebar Wrapper-->
      </aside>