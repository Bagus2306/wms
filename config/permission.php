<?php
/**
 * SISTEM MANAJEMEN AKSES - PERMISSION HANDLER
 * File: config/permission.php
 */

require_once 'config.php';

class Permission {
    
    private $db;
    private $user_id;
    private $role_id;
    private $role_name;
    private $permissions_cache = null;
    private $menus_cache = null;
    
    public function __construct($user_id = null) {
        $database = new Database();
        $this->db = $database->getConnection();
        
        if ($user_id) {
            $this->user_id = $user_id;
            $this->loadUserRole();
        } elseif (isset($_SESSION['user_id'])) {
            $this->user_id = $_SESSION['user_id'];
            $this->loadUserRole();
        }
    }
    
    /**
     * Load role user dari database
     */
    private function loadUserRole() {
        $query = "SELECT role FROM users WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $this->user_id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $this->role_id = $user['role'];
            $this->role_name = $this->getRoleName($this->role_id);
        }
    }
    
    /**
     * Get role name dari role ID
     */
    public function getRoleName($role_id) {
        $roles = [
            1 => 'Administrator',
            2 => 'Supervisor',
            3 => 'Checker',
            4 => 'Security',
            5 => 'Viewer',
            'admin' => 'Administrator',
            'supervisor' => 'Supervisor',
            'checker' => 'Checker',
            'security' => 'Security',
            'viewer' => 'Viewer'
        ];
        
        return isset($roles[$role_id]) ? $roles[$role_id] : 'Unknown';
    }
    
    /**
     * Set role manual (untuk testing/admin override)
     */
    public function setRole($role_id) {
        $this->role_id = $role_id;
        $this->role_name = $this->getRoleName($role_id);
        $this->permissions_cache = null;
        $this->menus_cache = null;
    }
    
    /**
     * Load semua permissions untuk role ini (caching)
     */
    private function loadPermissions() {
        if ($this->permissions_cache !== null) {
            return $this->permissions_cache;
        }
        
        // Admin selalu punya akses penuh
        if ($this->role_id == 1 || $this->role_id == 'admin') {
            $this->permissions_cache = ['*' => ['view' => true, 'create' => true, 'edit' => true, 'delete' => true, 'export' => true, 'print' => true]];
            return $this->permissions_cache;
        }
        
        $query = "SELECT * FROM permissions WHERE role_id = :role_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':role_id', $this->role_id);
        $stmt->execute();
        
        $permissions = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $permissions[$row['menu_id']] = [
                'view' => (bool)$row['can_view'],
                'create' => (bool)$row['can_create'],
                'edit' => (bool)$row['can_edit'],
                'delete' => (bool)$row['can_delete'],
                'export' => (bool)$row['can_export'],
                'print' => (bool)$row['can_print']
            ];
        }
        
        $this->permissions_cache = $permissions;
        return $permissions;
    }
    
    /**
     * Cek apakah user memiliki akses ke menu tertentu
     */
    public function hasAccess($menu_id, $action = 'view') {
        // Admin selalu punya akses
        if ($this->role_id == 1 || $this->role_id == 'admin') {
            return true;
        }
        
        $permissions = $this->loadPermissions();
        
        if (isset($permissions[$menu_id])) {
            return isset($permissions[$menu_id][$action]) ? $permissions[$menu_id][$action] : false;
        }
        
        return false;
    }
    
    /**
     * Cek akses view
     */
    public function canView($menu_id) {
        return $this->hasAccess($menu_id, 'view');
    }
    
    /**
     * Cek akses create
     */
    public function canCreate($menu_id) {
        return $this->hasAccess($menu_id, 'create');
    }
    
    /**
     * Cek akses edit
     */
    public function canEdit($menu_id) {
        return $this->hasAccess($menu_id, 'edit');
    }
    
    /**
     * Cek akses delete
     */
    public function canDelete($menu_id) {
        return $this->hasAccess($menu_id, 'delete');
    }
    
    /**
     * Cek akses export
     */
    public function canExport($menu_id) {
        return $this->hasAccess($menu_id, 'export');
    }
    
    /**
     * Cek akses print
     */
    public function canPrint($menu_id) {
        return $this->hasAccess($menu_id, 'print');
    }
    
    /**
     * Get semua menu yang dapat diakses user
     */
    public function getAccessibleMenus() {
        if ($this->menus_cache !== null) {
            return $this->menus_cache;
        }
        
        // Admin lihat semua menu
        if ($this->role_id == 1 || $this->role_id == 'admin') {
            $query = "SELECT * FROM menu WHERE is_active = 1 ORDER BY menu_order";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $this->menus_cache = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return $this->menus_cache;
        }
        
        // Non-admin lihat menu yang diizinkan
        $query = "SELECT m.* FROM menu m
                  INNER JOIN permissions p ON m.menu_id = p.menu_id
                  WHERE p.role_id = :role_id AND p.can_view = 1 AND m.is_active = 1
                  ORDER BY m.menu_order";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':role_id', $this->role_id);
        $stmt->execute();
        
        $this->menus_cache = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $this->menus_cache;
    }
    
    /**
     * Build menu tree untuk sidebar
     */
    public function buildMenuTree($menus, $parent_id = null) {
        $tree = [];
        foreach ($menus as $menu) {
            if ($menu['parent_id'] == $parent_id) {
                $children = $this->buildMenuTree($menus, $menu['id']);
                if ($children) {
                    $menu['children'] = $children;
                }
                $tree[] = $menu;
            }
        }
        return $tree;
    }
    
    /**
     * Generate sidebar HTML
     */
    public function renderSidebar() {
        $menus = $this->getAccessibleMenus();
        $menu_tree = $this->buildMenuTree($menus);
        
        $html = '';
        $current_page = basename($_SERVER['PHP_SELF']);
        $current_dir = basename(dirname($_SERVER['PHP_SELF']));
        
        foreach ($menu_tree as $menu) {
            // Skip menu tanpa akses view
            if (!$this->canView($menu['menu_id']) && $this->role_id != 1) {
                continue;
            }
            
            $is_active = false;
            $active_class = '';
            
            // Cek apakah menu ini aktif
            if (isset($menu['children']) && count($menu['children']) > 0) {
                // Parent menu - cek apakah ada child yang aktif
                foreach ($menu['children'] as $child) {
                    $child_url = basename($child['menu_url']);
                    $child_dir = basename(dirname($child['menu_url']));
                    
                    if ($current_page == $child_url || ($child_dir == $current_dir && $current_dir != 'production')) {
                        $is_active = true;
                        break;
                    }
                }
            } else {
                // Single menu
                $menu_url = basename($menu['menu_url']);
                $menu_dir = basename(dirname($menu['menu_url']));
                
                if ($current_page == $menu_url || ($menu_dir == $current_dir && $menu_dir != '' && $menu['menu_url'] != '#')) {
                    $is_active = true;
                }
            }
            
            if ($is_active) {
                $active_class = 'active';
            }
            
            if (isset($menu['children']) && count($menu['children']) > 0) {
                // Parent menu dengan children
                $collapse_id = 'menu-' . $menu['id'];
                $show_class = $is_active ? 'show' : '';
                
                $html .= '<li class="nav-item">';
                $html .= '<a href="#' . $collapse_id . '" class="nav-link ' . $active_class . '" data-bs-toggle="collapse">';
                $html .= '<i class="bi ' . $menu['menu_icon'] . '"></i>';
                $html .= '<span>' . $menu['menu_name'] . '</span>';
                $html .= '<i class="bi bi-chevron-down ms-auto" style="font-size: 12px;"></i>';
                $html .= '</a>';
                $html .= '<div class="collapse ' . $show_class . '" id="' . $collapse_id . '">';
                $html .= '<ul class="nav flex-column ms-3">';
                
                foreach ($menu['children'] as $child) {
                    if (!$this->canView($child['menu_id']) && $this->role_id != 1) {
                        continue;
                    }
                    
                    $child_url = basename($child['menu_url']);
                    $child_dir = basename(dirname($child['menu_url']));
                    $child_active = ($current_page == $child_url || ($child_dir == $current_dir && $child_dir != '')) ? 'active' : '';
                    
                    $html .= '<li class="nav-item">';
                    $html .= '<a href="' . $child['menu_url'] . '" class="nav-link ' . $child_active . '">';
                    $html .= '<i class="bi ' . $child['menu_icon'] . '"></i>';
                    $html .= '<span>' . $child['menu_name'] . '</span>';
                    $html .= '</a>';
                    $html .= '</li>';
                }
                
                $html .= '</ul>';
                $html .= '</div>';
                $html .= '</li>';
            } else {
                // Single menu
                $html .= '<li class="nav-item">';
                $html .= '<a href="' . $menu['menu_url'] . '" class="nav-link ' . $active_class . '">';
                $html .= '<i class="bi ' . $menu['menu_icon'] . '"></i>';
                $html .= '<span>' . $menu['menu_name'] . '</span>';
                $html .= '</a>';
                $html .= '</li>';
            }
        }
        
        return $html;
    }
    
    /**
     * Render bagian menu berdasarkan section
     */
    public function renderMenuSection($section_title, $menu_ids) {
        $menus = $this->getAccessibleMenus();
        $html = '';
        $has_visible = false;
        
        // Filter menu yang termasuk dalam section ini
        $section_menus = [];
        foreach ($menus as $menu) {
            if (in_array($menu['menu_id'], $menu_ids) && $this->canView($menu['menu_id'])) {
                $section_menus[] = $menu;
                $has_visible = true;
            }
        }
        
        if (!$has_visible) {
            return '';
        }
        
        $html .= '<li style="margin-top: 20px; color: rgba(255,255,255,0.5); font-size: 12px; padding-left: 15px;">';
        $html .= strtoupper($section_title);
        $html .= '</li>';
        
        foreach ($section_menus as $menu) {
            $current_page = basename($_SERVER['PHP_SELF']);
            $current_dir = basename(dirname($_SERVER['PHP_SELF']));
            $menu_url = basename($menu['menu_url']);
            $menu_dir = basename(dirname($menu['menu_url']));
            $active = ($current_page == $menu_url || ($menu_dir == $current_dir && $menu_dir != '' && $menu['menu_url'] != '#')) ? 'active' : '';
            
            $html .= '<li>';
            $html .= '<a href="' . $menu['menu_url'] . '" class="nav-link ' . $active . '">';
            $html .= '<i class="bi ' . $menu['menu_icon'] . '"></i>';
            $html .= '<span>' . $menu['menu_name'] . '</span>';
            $html .= '</a>';
            $html .= '</li>';
        }
        
        return $html;
    }
}

/**
 * Helper function untuk cek akses di halaman
 */
function checkAccess($menu_id, $action = 'view') {
    $perm = new Permission();
    if (!$perm->hasAccess($menu_id, $action)) {
        $_SESSION['error_message'] = "Anda tidak memiliki akses ke halaman ini!";
        header("Location: ../unauthorized.php");
        exit();
    }
}

/**
 * Helper function untuk generate sidebar
 */
function renderSidebar() {
    $perm = new Permission();
    return $perm->renderSidebar();
}

/**
 * Helper function untuk render menu section
 */
function renderMenuSection($title, $menu_ids) {
    $perm = new Permission();
    return $perm->renderMenuSection($title, $menu_ids);
}

/**
 * Helper function untuk cek button permission
 */
function canAccess($menu_id, $action = 'view') {
    $perm = new Permission();
    return $perm->hasAccess($menu_id, $action);
}

/**
 * Initialize permission di setiap halaman
 */
function initPermission($menu_id) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
    
    checkAccess($menu_id, 'view');
}
?>