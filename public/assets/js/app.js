/**
 * Uganda Agricultural Enhancement Platform
 * Frontend Application - Single Page Application
 */

// ===== API Service =====
const API_BASE = '/api';

class API {
    static async request(endpoint, method = 'GET', body = null) {
        const url = `${API_BASE}/${endpoint}`;
        const options = {
            method,
            headers: {
                'Content-Type': 'application/json',
            }
        };
        
        const token = localStorage.getItem('token');
        if (token) {
            options.headers['Authorization'] = `Bearer ${token}`;
        }
        
        if (body) {
            options.body = JSON.stringify(body);
        }
        
        try {
            const response = await fetch(url, options);
            const data = await response.json();
            
            if (!response.ok) {
                throw new Error(data.message || `HTTP ${response.status}`);
            }
            
            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }
    
    static get(endpoint) { return this.request(endpoint, 'GET'); }
    static post(endpoint, body) { return this.request(endpoint, 'POST', body); }
    static put(endpoint, body) { return this.request(endpoint, 'PUT', body); }
    static delete(endpoint) { return this.request(endpoint, 'DELETE'); }
}

// ===== State Management =====
class Store {
    constructor() {
        this.state = {
            user: null,
            token: localStorage.getItem('token'),
            isLoggedIn: !!localStorage.getItem('token'),
            isDarkMode: localStorage.getItem('darkMode') === 'true',
            sidebarOpen: window.innerWidth >= 1024,
            currentRoute: '/',
            notifications: [],
            unreadCount: 0,
            loading: false,
        };
        this.listeners = [];
        
        if (this.state.isDarkMode) {
            document.documentElement.classList.add('dark');
        }
    }
    
    subscribe(fn) { this.listeners.push(fn); }
    
    setState(newState) {
        this.state = { ...this.state, ...newState };
        this.listeners.forEach(fn => fn(this.state));
    }
    
    getState() { return this.state; }
    
    login(user, token) {
        localStorage.setItem('token', token);
        localStorage.setItem('user', JSON.stringify(user));
        this.setState({ user, token, isLoggedIn: true });
    }
    
    logout() {
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        this.setState({ user: null, token: null, isLoggedIn: false });
    }
    
    toggleDarkMode() {
        const newMode = !this.state.isDarkMode;
        localStorage.setItem('darkMode', newMode);
        document.documentElement.classList.toggle('dark', newMode);
        this.setState({ isDarkMode: newMode });
    }
    
    toggleSidebar() {
        this.setState({ sidebarOpen: !this.state.sidebarOpen });
    }
}

const store = new Store();

// ===== Toast Notifications =====
class Toast {
    static container = null;
    
    static init() {
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.className = 'fixed top-4 right-4 z-[100] space-y-2';
            document.body.appendChild(this.container);
        }
    }
    
    static show(message, type = 'success', duration = 4000) {
        this.init();
        
        const colors = {
            success: 'bg-primary-500 text-white',
            error: 'bg-red-500 text-white',
            warning: 'bg-amber-500 text-white',
            info: 'bg-blue-500 text-white',
        };
        
        const icons = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle',
        };
        
        const toast = document.createElement('div');
        toast.className = `${colors[type]} px-4 py-3 rounded-lg shadow-lg flex items-center gap-3 min-w-[300px] toast-enter`;
        toast.innerHTML = `
            <i class="fas ${icons[type]}"></i>
            <span class="text-sm font-medium flex-1">${message}</span>
            <button onclick="this.parentElement.remove()" class="opacity-75 hover:opacity-100">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        this.container.appendChild(toast);
        
        requestAnimationFrame(() => {
            toast.classList.remove('toast-enter');
            toast.classList.add('toast-enter-active');
        });
        
        setTimeout(() => {
            toast.classList.add('toast-exit-active');
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }
}

// ===== Router =====
class Router {
    constructor() {
        this.routes = {
            '/': { page: 'Dashboard', title: 'Dashboard', icon: 'fa-tachometer-alt', requiresAuth: true },
            '/farmers': { page: 'Farmers', title: 'Farmers', icon: 'fa-tractor', requiresAuth: true },
            '/farmers/:id': { page: 'FarmerDetail', title: 'Farmer Profile', icon: 'fa-tractor', requiresAuth: true },
            '/farms': { page: 'Farms', title: 'Farms', icon: 'fa-seedling', requiresAuth: true },
            '/crops': { page: 'Crops', title: 'Crops', icon: 'fa-leaf', requiresAuth: true },
            '/marketplace': { page: 'Marketplace', title: 'Marketplace', icon: 'fa-store', requiresAuth: false },
            '/products/:id': { page: 'ProductDetail', title: 'Product', icon: 'fa-box', requiresAuth: false },
            '/orders': { page: 'Orders', title: 'My Orders', icon: 'fa-shopping-cart', requiresAuth: true },
            '/experts': { page: 'Experts', title: 'Experts', icon: 'fa-user-tie', requiresAuth: true },
            '/questions': { page: 'Questions', title: 'Ask an Expert', icon: 'fa-question-circle', requiresAuth: true },
            '/consultations': { page: 'Consultations', title: 'Consultations', icon: 'fa-calendar-check', requiresAuth: true },
            '/knowledge': { page: 'Knowledge', title: 'Knowledge Center', icon: 'fa-book', requiresAuth: false },
            '/articles/:slug': { page: 'ArticleDetail', title: 'Article', icon: 'fa-file-alt', requiresAuth: false },
            '/weather': { page: 'Weather', title: 'Weather', icon: 'fa-cloud-sun', requiresAuth: false },
            '/messages': { page: 'Messages', title: 'Messages', icon: 'fa-comments', requiresAuth: true },
            '/subscription': { page: 'Subscription', title: 'Subscription', icon: 'fa-crown', requiresAuth: true },
            '/profile': { page: 'Profile', title: 'My Profile', icon: 'fa-user', requiresAuth: true },
            '/reports': { page: 'Reports', title: 'Reports', icon: 'fa-chart-bar', requiresAuth: true, adminOnly: true },
            '/users': { page: 'Users', title: 'Users', icon: 'fa-users', requiresAuth: true, adminOnly: true },
            '/sms': { page: 'SMS', title: 'SMS Management', icon: 'fa-sms', requiresAuth: true, adminOnly: true },
            '/login': { page: 'Login', title: 'Login', icon: 'fa-sign-in-alt', requiresAuth: false, publicOnly: true },
            '/register': { page: 'Register', title: 'Register', icon: 'fa-user-plus', requiresAuth: false, publicOnly: true },
        };
        
        window.addEventListener('popstate', () => this.handleRoute());
    }
    
    navigate(path) {
        window.history.pushState({}, '', path);
        this.handleRoute();
    }
    
    handleRoute() {
        const path = window.location.pathname;
        const state = store.getState();
        
        // Find matching route
        let route = null;
        let params = {};
        
        for (const [pattern, config] of Object.entries(this.routes)) {
            const regex = new RegExp('^' + pattern.replace(/:([^/]+)/g, '([^/]+)') + '$');
            const match = path.match(regex);
            if (match) {
                route = config;
                const paramNames = pattern.match(/:([^/]+)/g) || [];
                paramNames.forEach((name, i) => {
                    params[name.slice(1)] = match[i + 1];
                });
                break;
            }
        }
        
        if (!route) {
            route = this.routes['/'];
        }
        
        // Auth checks
        if (route.requiresAuth && !state.isLoggedIn) {
            this.navigate('/login');
            return;
        }
        
        if (route.publicOnly && state.isLoggedIn) {
            this.navigate('/');
            return;
        }
        
        if (route.adminOnly && state.user?.role_name !== 'super_admin' && state.user?.role_name !== 'admin') {
            this.navigate('/');
            Toast.show('Access denied', 'error');
            return;
        }
        
        store.setState({ currentRoute: path });
        renderPage(route.page, params);
    }
}

const router = new Router();

// ===== Page Components =====

// Layout Component
function renderLayout(content) {
    const state = store.getState();
    const user = state.user;
    
    const navItems = [
        { route: '/', icon: 'fa-tachometer-alt', label: 'Dashboard', requiresAuth: true },
        { route: '/farmers', icon: 'fa-tractor', label: 'Farmers', requiresAuth: true },
        { route: '/farms', icon: 'fa-seedling', label: 'Farms', requiresAuth: true },
        { route: '/crops', icon: 'fa-leaf', label: 'Crops', requiresAuth: true },
        { route: '/marketplace', icon: 'fa-store', label: 'Marketplace' },
        { route: '/orders', icon: 'fa-shopping-cart', label: 'Orders', requiresAuth: true },
        { route: '/experts', icon: 'fa-user-tie', label: 'Experts' },
        { route: '/questions', icon: 'fa-question-circle', label: 'Q&A', requiresAuth: true },
        { route: '/knowledge', icon: 'fa-book', label: 'Knowledge' },
        { route: '/weather', icon: 'fa-cloud-sun', label: 'Weather' },
        { route: '/messages', icon: 'fa-comments', label: 'Messages', requiresAuth: true },
        { route: '/subscription', icon: 'fa-crown', label: 'Subscription', requiresAuth: true },
        { route: '/reports', icon: 'fa-chart-bar', label: 'Reports', requiresAuth: true, adminOnly: true },
        { route: '/users', icon: 'fa-users', label: 'Users', requiresAuth: true, adminOnly: true },
        { route: '/sms', icon: 'fa-sms', label: 'SMS', requiresAuth: true, adminOnly: true },
    ];
    
    const filteredNav = navItems.filter(item => {
        if (item.requiresAuth && !state.isLoggedIn) return false;
        if (item.adminOnly && user?.role_name !== 'super_admin' && user?.role_name !== 'admin') return false;
        return true;
    });
    
    return `
        <div class="flex h-screen overflow-hidden">
            <!-- Sidebar -->
            <aside id="sidebar" class="${state.sidebarOpen ? 'translate-x-0' : '-translate-x-full'} 
                fixed lg:static lg:translate-x-0 z-40 w-64 h-full bg-white dark:bg-slate-800 
                border-r border-gray-200 dark:border-slate-700 flex flex-col transition-transform duration-300">
                
                <!-- Logo -->
                <div class="h-16 flex items-center px-6 border-b border-gray-200 dark:border-slate-700">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-primary-600 flex items-center justify-center">
                            <i class="fas fa-seedling text-white text-sm"></i>
                        </div>
                        <div>
                            <h1 class="font-bold text-sm text-gray-900 dark:text-white leading-tight">UAEP</h1>
                            <p class="text-[10px] text-gray-500 dark:text-gray-400">Agricultural Platform</p>
                        </div>
                    </div>
                    <button onclick="store.toggleSidebar()" class="lg:hidden ml-auto text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <!-- Navigation -->
                <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
                    ${filteredNav.map(item => `
                        <a href="${item.route}" 
                           onclick="event.preventDefault(); router.navigate('${item.route}');"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                           ${state.currentRoute === item.route || state.currentRoute.startsWith(item.route + '/') 
                               ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400' 
                               : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-700/50 hover:text-gray-900 dark:hover:text-white'}">
                            <i class="fas ${item.icon} w-5 text-center ${state.currentRoute === item.route ? 'text-primary-600' : ''}"></i>
                            ${item.label}
                        </a>
                    `).join('')}
                </nav>
                
                <!-- User Section -->
                <div class="border-t border-gray-200 dark:border-slate-700 p-4">
                    ${state.isLoggedIn ? `
                        <div class="flex items-center gap-3">
                            <img src="${user?.avatar || 'https://ui-avatars.com/api/?name=' + encodeURIComponent((user?.first_name || '') + ' ' + (user?.last_name || '')) + '&background=16a34a&color=fff'}" 
                                 class="w-9 h-9 rounded-full object-cover border-2 border-primary-200">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900 dark:text-white truncate">${user?.first_name || ''} ${user?.last_name || ''}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 capitalize">${(user?.role_display || user?.role_name || '').replace('_', ' ')}</p>
                            </div>
                        </div>
                        <div class="mt-3 space-y-1">
                            <a href="/profile" onclick="event.preventDefault(); router.navigate('/profile');" 
                               class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-slate-700 rounded-md">
                                <i class="fas fa-user-circle w-4"></i> Profile
                            </a>
                            <button onclick="handleLogout()" 
                                    class="w-full flex items-center gap-2 px-3 py-1.5 text-xs text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-md">
                                <i class="fas fa-sign-out-alt w-4"></i> Logout
                            </button>
                        </div>
                    ` : `
                        <div class="space-y-2">
                            <a href="/login" onclick="event.preventDefault(); router.navigate('/login');"
                               class="block w-full text-center px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700">
                                Login
                            </a>
                            <a href="/register" onclick="event.preventDefault(); router.navigate('/register');"
                               class="block w-full text-center px-4 py-2 border border-gray-200 dark:border-slate-600 text-gray-700 dark:text-gray-300 rounded-lg text-sm font-medium hover:bg-gray-50 dark:hover:bg-slate-700">
                                Register
                            </a>
                        </div>
                    `}
                </div>
            </aside>
            
            <!-- Mobile overlay -->
            ${state.sidebarOpen ? `<div onclick="store.toggleSidebar()" class="fixed inset-0 bg-black/50 z-30 lg:hidden"></div>` : ''}
            
            <!-- Main Content -->
            <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
                <!-- Top Bar -->
                <header class="h-16 glass border-b border-gray-200 dark:border-slate-700 flex items-center px-4 lg:px-6 z-20">
                    <button onclick="store.toggleSidebar()" class="lg:hidden mr-4 text-gray-500 hover:text-gray-700">
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                    
                    <div class="flex-1">
                        <h2 class="text-lg font-semibold text-gray-800 dark:text-white" id="page-title">Dashboard</h2>
                    </div>
                    
                    <div class="flex items-center gap-3">
                        <!-- Dark Mode Toggle -->
                        <button onclick="store.toggleDarkMode()" 
                                class="p-2 rounded-lg text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-700 transition-colors">
                            <i class="fas ${state.isDarkMode ? 'fa-sun' : 'fa-moon'}"></i>
                        </button>
                        
                        ${state.isLoggedIn ? `
                            <!-- Notifications -->
                            <button onclick="router.navigate('/messages')" class="relative p-2 rounded-lg text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-700 transition-colors">
                                <i class="fas fa-bell"></i>
                                ${state.unreadCount > 0 ? `<span class="absolute top-1 right-1 w-4 h-4 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">${state.unreadCount}</span>` : ''}
                            </button>
                        ` : ''}
                    </div>
                </header>
                
                <!-- Page Content -->
                <main class="flex-1 overflow-y-auto p-4 lg:p-6" id="page-content">
                    <div class="fade-in">${content}</div>
                </main>
            </div>
        </div>
    `;
}

// Dashboard Page
async function DashboardPage() {
    try {
        const stats = await API.get('dashboard/stats');
        const s = stats.data;
        
        return `
            <div class="space-y-6">
                <!-- Stats Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    ${statCard('Total Farmers', s.users?.farmers?.toLocaleString() || '0', 'fa-tractor', 'bg-primary-50 dark:bg-primary-900/20 text-primary-600', '+12%')}
                    ${statCard('Active Products', s.marketplace?.active_products?.toLocaleString() || '0', 'fa-store', 'bg-blue-50 dark:bg-blue-900/20 text-blue-600', '+8%')}
                    ${statCard('Active Orders', s.marketplace?.active_orders?.toLocaleString() || '0', 'fa-shopping-cart', 'bg-amber-50 dark:bg-amber-900/20 text-amber-600', '+23%')}
                    ${statCard('Revenue (30d)', 'UGX ' + (s.subscriptions?.revenue_30d?.toLocaleString() || '0'), 'fa-money-bill-wave', 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600', '+15%')}
                </div>
                
                <!-- Two Column Layout -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Main Content -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Quick Actions -->
                        <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 p-5">
                            <h3 class="font-semibold text-gray-900 dark:text-white mb-4">Quick Actions</h3>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                ${quickAction('List Product', 'fa-plus', 'bg-primary-50 dark:bg-primary-900/20 text-primary-600', '/marketplace')}
                                ${quickAction('Ask Expert', 'fa-user-tie', 'bg-blue-50 dark:bg-blue-900/20 text-blue-600', '/questions')}
                                ${quickAction('Check Weather', 'fa-cloud-sun', 'bg-sky-50 dark:bg-sky-900/20 text-sky-600', '/weather')}
                                ${quickAction('Read Articles', 'fa-book', 'bg-purple-50 dark:bg-purple-900/20 text-purple-600', '/knowledge')}
                            </div>
                        </div>
                        
                        <!-- Recent Activity Chart Placeholder -->
                        <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 p-5">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="font-semibold text-gray-900 dark:text-white">Activity Overview</h3>
                                <select class="text-xs border border-gray-200 dark:border-slate-600 rounded-lg px-2 py-1 bg-transparent dark:text-white" id="chartPeriod" onchange="loadChart()">
                                    <option value="7d">Last 7 Days</option>
                                    <option value="30d" selected>Last 30 Days</option>
                                    <option value="90d">Last 90 Days</option>
                                </select>
                            </div>
                            <div class="h-64 flex items-end justify-between gap-2" id="chart-container">
                                ${generateBarChart()}
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sidebar -->
                    <div class="space-y-6">
                        <!-- Subscription Status -->
                        <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 p-5">
                            <h3 class="font-semibold text-gray-900 dark:text-white mb-3">My Subscription</h3>
                            <div class="bg-primary-50 dark:bg-primary-900/20 rounded-lg p-4 text-center">
                                <i class="fas fa-crown text-3xl text-primary-500 mb-2"></i>
                                <p class="font-semibold text-gray-900 dark:text-white">Premium Farmer</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Renews on Dec 15, 2024</p>
                                <button onclick="router.navigate('/subscription')" class="mt-3 px-4 py-1.5 bg-primary-600 text-white text-xs font-medium rounded-lg hover:bg-primary-700">
                                    Manage
                                </button>
                            </div>
                        </div>
                        
                        <!-- Weather Widget -->
                        <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 p-5">
                            <h3 class="font-semibold text-gray-900 dark:text-white mb-3">Weather - Kampala</h3>
                            <div class="flex items-center gap-4">
                                <i class="fas fa-cloud-sun text-4xl text-amber-500"></i>
                                <div>
                                    <p class="text-2xl font-bold text-gray-900 dark:text-white">28°C</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Partly Cloudy</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">H: 30° L: 18°</p>
                                </div>
                            </div>
                            <div class="mt-3 text-xs bg-sky-50 dark:bg-sky-900/20 text-sky-700 dark:text-sky-400 p-2 rounded-lg">
                                <i class="fas fa-info-circle mr-1"></i> Good conditions for field activities
                            </div>
                            <a href="/weather" onclick="event.preventDefault(); router.navigate('/weather');" class="mt-3 block text-center text-xs text-primary-600 hover:underline">View Full Forecast →</a>
                        </div>
                        
                        <!-- Latest Articles -->
                        <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 p-5">
                            <h3 class="font-semibold text-gray-900 dark:text-white mb-3">Latest Articles</h3>
                            <div class="space-y-3" id="dashboard-articles">
                                <div class="animate-pulse space-y-3">
                                    <div class="h-3 bg-gray-200 dark:bg-slate-700 rounded w-full"></div>
                                    <div class="h-3 bg-gray-200 dark:bg-slate-700 rounded w-3/4"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    } catch (err) {
        return errorPage(err.message);
    }
}

function statCard(title, value, icon, colorClass, change) {
    return `
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 p-5 card-hover">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 font-medium uppercase tracking-wider">${title}</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white mt-1">${value}</p>
                </div>
                <div class="w-10 h-10 rounded-lg ${colorClass} flex items-center justify-center">
                    <i class="fas ${icon}"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-1">
                <span class="text-xs font-medium text-emerald-600"><i class="fas fa-arrow-up mr-0.5"></i>${change}</span>
                <span class="text-xs text-gray-400">vs last month</span>
            </div>
        </div>
    `;
}

function quickAction(label, icon, colorClass, route) {
    return `
        <button onclick="router.navigate('${route}')" class="p-3 rounded-lg ${colorClass} hover:opacity-80 transition-opacity text-center">
            <i class="fas ${icon} text-lg mb-1 block"></i>
            <span class="text-xs font-medium">${label}</span>
        </button>
    `;
}

function generateBarChart() {
    const bars = [];
    for (let i = 0; i < 12; i++) {
        const height = 30 + Math.random() * 70;
        bars.push(`<div class="flex-1 bg-primary-200 dark:bg-primary-800 rounded-t" style="height: ${height}%"></div>`);
    }
    return bars.join('');
}

// Farmers Page
async function FarmersPage() {
    try {
        const data = await API.get('farmers?page=1&per_page=10');
        const farmers = data.data;
        
        return `
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Farmers</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">${farmers.total || 0} registered farmers</p>
                    </div>
                    <div class="flex gap-2">
                        <input type="text" placeholder="Search farmers..." 
                               class="px-4 py-2 border border-gray-200 dark:border-slate-600 rounded-lg text-sm bg-white dark:bg-slate-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               oninput="searchFarmers(this.value)">
                        <button onclick="router.navigate('/farmers')" class="px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700">
                            <i class="fas fa-plus mr-1"></i> Add
                        </button>
                    </div>
                </div>
                
                <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-slate-700/50 text-gray-500 dark:text-gray-400 text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left">Farmer</th>
                                    <th class="px-4 py-3 text-left">Code</th>
                                    <th class="px-4 py-3 text-left">Type</th>
                                    <th class="px-4 py-3 text-left">District</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Rating</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-slate-700">
                                ${(farmers.items || []).map(f => `
                                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/30 transition-colors">
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-3">
                                                <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(f.first_name + ' ' + f.last_name)}&background=random" 
                                                     class="w-8 h-8 rounded-full">
                                                <div>
                                                    <p class="font-medium text-gray-900 dark:text-white">${f.first_name} ${f.last_name}</p>
                                                    <p class="text-xs text-gray-500">${f.email || ''}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300 font-mono text-xs">${f.farmer_code}</td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-1 rounded-full text-xs font-medium ${getFarmerTypeColor(f.farmer_type)}">
                                                ${(f.farmer_type || '').replace('_', ' ')}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">${f.district || 'N/A'}</td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-1 rounded-full text-xs font-medium ${getStatusColor(f.verification_status)}">
                                                ${f.verification_status}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-1 text-amber-500">
                                                <i class="fas fa-star text-xs"></i>
                                                <span class="text-xs font-medium">${f.rating || 'N/A'}</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <button onclick="router.navigate('/farmers/${f.id}')" class="text-primary-600 hover:text-primary-700 text-xs font-medium">
                                                View
                                            </button>
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                    ${renderPagination(farmers, 'farmers')}
                </div>
            </div>
        `;
    } catch (err) {
        return errorPage(err.message);
    }
}

function getFarmerTypeColor(type) {
    const colors = {
        small_scale: 'bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400',
        commercial: 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400',
        cooperative_member: 'bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-400',
        subsistence: 'bg-gray-50 dark:bg-gray-700 text-gray-700 dark:text-gray-300',
    };
    return colors[type] || colors.subsistence;
}

function getStatusColor(status) {
    const colors = {
        verified: 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400',
        pending: 'bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400',
        unverified: 'bg-gray-50 dark:bg-gray-700 text-gray-700 dark:text-gray-300',
        active: 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400',
        inactive: 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400',
    };
    return colors[status] || colors.unverified;
}

function renderPagination(data, route) {
    if (!data.total_pages || data.total_pages <= 1) return '';
    
    return `
        <div class="flex items-center justify-between px-4 py-3 border-t border-gray-200 dark:border-slate-700">
            <p class="text-xs text-gray-500 dark:text-gray-400">Showing ${(data.page - 1) * data.per_page + 1} - ${Math.min(data.page * data.per_page, data.total)} of ${data.total}</p>
            <div class="flex gap-1">
                <button ${data.page === 1 ? 'disabled' : ''} class="px-3 py-1 text-xs border border-gray-200 dark:border-slate-600 rounded hover:bg-gray-50 dark:hover:bg-slate-700 disabled:opacity-50">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button ${data.page >= data.total_pages ? 'disabled' : ''} class="px-3 py-1 text-xs border border-gray-200 dark:border-slate-600 rounded hover:bg-gray-50 dark:hover:bg-slate-700 disabled:opacity-50">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    `;
}

// Marketplace Page
async function MarketplacePage() {
    try {
        const [productsData, categoriesData] = await Promise.all([
            API.get('products?page=1&per_page=12'),
            API.get('product-categories'),
        ]);
        
        const products = productsData.data;
        const categories = categoriesData.data || [];
        
        return `
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Marketplace</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Buy and sell agricultural products</p>
                    </div>
                    <button onclick="router.navigate('/marketplace')" class="px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700">
                        <i class="fas fa-plus mr-1"></i> List Product
                    </button>
                </div>
                
                <!-- Categories -->
                <div class="flex gap-2 overflow-x-auto pb-2">
                    <button class="px-3 py-1.5 bg-primary-600 text-white rounded-full text-xs font-medium whitespace-nowrap">All</button>
                    ${categories.slice(0, 8).map(c => `
                        <button class="px-3 py-1.5 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-600 text-gray-600 dark:text-gray-300 rounded-full text-xs font-medium whitespace-nowrap hover:bg-gray-50 dark:hover:bg-slate-700">
                            ${c.name}
                        </button>
                    `).join('')}
                </div>
                
                <!-- Products Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    ${(products.items || []).map(p => `
                        <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 overflow-hidden card-hover cursor-pointer"
                             onclick="router.navigate('/products/${p.id}')">
                            <div class="h-40 bg-gradient-to-br from-primary-100 to-primary-50 dark:from-primary-900/30 dark:to-primary-800/20 flex items-center justify-center">
                                ${p.primary_image 
                                    ? `<img src="${p.primary_image}" class="w-full h-full object-cover">`
                                    : `<i class="fas fa-box-open text-4xl text-primary-300 dark:text-primary-700"></i>`
                                }
                            </div>
                            <div class="p-4">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <span class="text-[10px] font-medium text-primary-600 dark:text-primary-400 uppercase">${p.category_name}</span>
                                        <h3 class="font-semibold text-gray-900 dark:text-white text-sm mt-0.5 line-clamp-1">${p.name}</h3>
                                    </div>
                                    ${p.price_negotiable ? `<span class="text-[10px] bg-amber-50 dark:bg-amber-900/20 text-amber-600 px-1.5 py-0.5 rounded">Negotiable</span>` : ''}
                                </div>
                                <div class="mt-2 flex items-center justify-between">
                                    <span class="text-lg font-bold text-primary-700 dark:text-primary-400">UGX ${(p.price || 0).toLocaleString()}</span>
                                    <span class="text-xs text-gray-500">/${p.unit}</span>
                                </div>
                                <div class="mt-2 flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                    <i class="fas fa-map-marker-alt text-gray-400"></i>
                                    <span>${p.district || 'Uganda'}</span>
                                    <span class="ml-auto">${p.quality_grade}</span>
                                </div>
                                <div class="mt-3 pt-3 border-t border-gray-100 dark:border-slate-700 flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-xs font-medium text-gray-600">
                                        ${(p.first_name || 'U')[0]}
                                    </div>
                                    <span class="text-xs text-gray-600 dark:text-gray-300">${p.first_name} ${p.last_name}</span>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
                
                ${renderPagination(products, 'marketplace')}
            </div>
        `;
    } catch (err) {
        return errorPage(err.message);
    }
}

// Knowledge Center Page
async function KnowledgePage() {
    try {
        const [articlesData, categoriesData] = await Promise.all([
            API.get('articles?page=1&per_page=9'),
            API.get('categories'),
        ]);
        
        const articles = articlesData.data;
        const categories = categoriesData.data || [];
        
        return `
            <div class="space-y-4">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Knowledge Center</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Agricultural guides, tutorials, and best practices</p>
                </div>
                
                <!-- Search -->
                <div class="relative">
                    <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" placeholder="Search articles, guides, tutorials..." 
                           class="w-full pl-11 pr-4 py-3 border border-gray-200 dark:border-slate-600 rounded-xl text-sm bg-white dark:bg-slate-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                </div>
                
                <!-- Categories -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    ${categories.map(c => `
                        <button class="p-3 rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors text-left">
                            <div class="w-8 h-8 rounded-lg mb-2 flex items-center justify-center" style="background-color: ${c.color}20; color: ${c.color}">
                                <i class="fas fa-${c.icon || 'folder'} text-sm"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-900 dark:text-white">${c.name}</p>
                            <p class="text-xs text-gray-500">${c.article_count || 0} articles</p>
                        </button>
                    `).join('')}
                </div>
                
                <!-- Articles -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    ${(articles.items || []).map(a => `
                        <article class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 overflow-hidden card-hover cursor-pointer"
                                 onclick="router.navigate('/articles/${a.slug}')">
                            <div class="h-36 bg-gradient-to-br from-primary-100 to-primary-50 dark:from-primary-900/30 dark:to-primary-800/20 flex items-center justify-center">
                                ${a.featured_image 
                                    ? `<img src="${a.featured_image}" class="w-full h-full object-cover">`
                                    : `<i class="fas fa-book-open text-3xl text-primary-300 dark:text-primary-700"></i>`
                                }
                            </div>
                            <div class="p-4">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="text-[10px] font-medium px-2 py-0.5 rounded-full" style="background-color: ${a.category_color || '#16a34a'}20; color: ${a.category_color || '#16a34a'}">
                                        ${a.category_name}
                                    </span>
                                    <span class="text-[10px] text-gray-400">${a.reading_time || '5'} min read</span>
                                </div>
                                <h3 class="font-semibold text-gray-900 dark:text-white text-sm line-clamp-2">${a.title}</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2">${a.summary || ''}</p>
                                <div class="mt-3 flex items-center gap-2 text-xs text-gray-400">
                                    <span>By ${a.first_name} ${a.last_name}</span>
                                    <span class="ml-auto">${new Date(a.published_at).toLocaleDateString()}</span>
                                </div>
                            </div>
                        </article>
                    `).join('')}
                </div>
                
                ${renderPagination(articles, 'knowledge')}
            </div>
        `;
    } catch (err) {
        return errorPage(err.message);
    }
}

// Weather Page
async function WeatherPage() {
    try {
        const [locations, current, alerts] = await Promise.all([
            API.get('weather/locations'),
            API.get('weather/current'),
            API.get('weather/alerts'),
        ]);
        
        const locs = locations.data || [];
        const curr = current.data || {};
        const alertList = alerts.data || [];
        
        return `
            <div class="space-y-4">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Weather Information</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Forecasts and alerts for farming regions</p>
                </div>
                
                <!-- Weather Alerts -->
                ${alertList.length > 0 ? `
                    <div class="space-y-2">
                        ${alertList.slice(0, 3).map(a => `
                            <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl p-4 flex gap-3">
                                <i class="fas fa-exclamation-triangle text-red-500 mt-0.5"></i>
                                <div>
                                    <p class="font-semibold text-red-800 dark:text-red-400 text-sm">${a.title}</p>
                                    <p class="text-xs text-red-600 dark:text-red-300 mt-1">${a.description}</p>
                                    <p class="text-xs text-red-500 mt-1 font-medium">Advisory: ${a.advisory}</p>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                ` : ''}
                
                <!-- Current Weather Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    ${(Array.isArray(curr) ? curr : []).map(w => `
                        <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 p-5">
                            <div class="flex items-center justify-between mb-3">
                                <div>
                                    <h3 class="font-semibold text-gray-900 dark:text-white">${w.location_name || w.district}</h3>
                                    <p class="text-xs text-gray-500">${w.region || 'Uganda'}</p>
                                </div>
                                <i class="fas ${getWeatherIcon(w.condition_code)} text-2xl text-amber-500"></i>
                            </div>
                            <div class="flex items-baseline gap-1">
                                <span class="text-3xl font-bold text-gray-900 dark:text-white">${Math.round(w.temperature_max || 0)}°</span>
                                <span class="text-sm text-gray-500">/ ${Math.round(w.temperature_min || 0)}°C</span>
                            </div>
                            <p class="text-sm text-gray-600 dark:text-gray-300 mt-1 capitalize">${w.condition_text}</p>
                            <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                                <div class="bg-gray-50 dark:bg-slate-700 rounded-lg p-2">
                                    <i class="fas fa-tint text-blue-500"></i>
                                    <p class="text-gray-600 dark:text-gray-300 mt-1">${w.humidity || 0}%</p>
                                </div>
                                <div class="bg-gray-50 dark:bg-slate-700 rounded-lg p-2">
                                    <i class="fas fa-wind text-gray-400"></i>
                                    <p class="text-gray-600 dark:text-gray-300 mt-1">${w.wind_speed || 0}km/h</p>
                                </div>
                                <div class="bg-gray-50 dark:bg-slate-700 rounded-lg p-2">
                                    <i class="fas fa-cloud-rain text-sky-500"></i>
                                    <p class="text-gray-600 dark:text-gray-300 mt-1">${w.precipitation_chance || 0}%</p>
                                </div>
                            </div>
                            ${w.advisory ? `
                                <div class="mt-3 bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 text-xs p-2 rounded-lg">
                                    <i class="fas fa-seedling mr-1"></i>${w.advisory}
                                </div>
                            ` : ''}
                        </div>
                    `).join('')}
                </div>
                
                <!-- Locations List -->
                <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 p-5">
                    <h3 class="font-semibold text-gray-900 dark:text-white mb-3">Available Locations</h3>
                    <div class="flex flex-wrap gap-2">
                        ${locs.map(l => `
                            <span class="px-3 py-1 bg-gray-100 dark:bg-slate-700 rounded-full text-xs text-gray-600 dark:text-gray-300">${l.district}</span>
                        `).join('')}
                    </div>
                </div>
            </div>
        `;
    } catch (err) {
        return errorPage(err.message);
    }
}

function getWeatherIcon(condition) {
    const icons = {
        sunny: 'fa-sun',
        partly_cloudy: 'fa-cloud-sun',
        cloudy: 'fa-cloud',
        rainy: 'fa-cloud-rain',
        stormy: 'fa-bolt',
        foggy: 'fa-smog',
    };
    return icons[condition] || 'fa-cloud-sun';
}

// Login Page
function LoginPage() {
    return `
        <div class="min-h-[80vh] flex items-center justify-center">
            <div class="w-full max-w-md">
                <div class="text-center mb-8">
                    <div class="w-16 h-16 rounded-2xl bg-primary-600 flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-seedling text-2xl text-white"></i>
                    </div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Welcome Back</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Sign in to your account</p>
                </div>
                
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-6 shadow-sm">
                    <form onsubmit="handleLogin(event)" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email or Phone</label>
                            <input type="text" name="email_or_phone" required
                                   class="w-full px-4 py-2.5 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Enter email or phone number">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password</label>
                            <input type="password" name="password" required
                                   class="w-full px-4 py-2.5 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Enter your password">
                        </div>
                        <div class="flex items-center justify-between">
                            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                                <input type="checkbox" class="rounded border-gray-300 text-primary-600">
                                Remember me
                            </label>
                            <a href="/forgot-password" onclick="event.preventDefault(); router.navigate('/forgot-password');" 
                               class="text-sm text-primary-600 hover:underline">Forgot password?</a>
                        </div>
                        <button type="submit" class="w-full py-2.5 bg-primary-600 text-white rounded-lg font-medium hover:bg-primary-700 transition-colors">
                            Sign In
                        </button>
                    </form>
                    
                    <div class="mt-6 text-center">
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Don't have an account? 
                            <a href="/register" onclick="event.preventDefault(); router.navigate('/register');" class="text-primary-600 font-medium hover:underline">Register</a>
                        </p>
                    </div>
                </div>
                
                <!-- Demo Credentials -->
                <div class="mt-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl p-4">
                    <p class="text-xs font-medium text-amber-800 dark:text-amber-400 mb-2"><i class="fas fa-info-circle mr-1"></i> Demo Credentials</p>
                    <div class="space-y-1 text-xs text-amber-700 dark:text-amber-300">
                        <p><strong>Super Admin:</strong> superadmin@agriculture.go.ug / Password123!</p>
                        <p><strong>Farmer:</strong> farmer.john@email.com / Password123!</p>
                        <p><strong>Buyer:</strong> buyer.tropical@email.com / Password123!</p>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Register Page
function RegisterPage() {
    return `
        <div class="min-h-[80vh] flex items-center justify-center py-8">
            <div class="w-full max-w-lg">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 rounded-2xl bg-primary-600 flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-seedling text-2xl text-white"></i>
                    </div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Create Account</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Join Uganda's agricultural community</p>
                </div>
                
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-6 shadow-sm">
                    <form onsubmit="handleRegister(event)" class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">First Name</label>
                                <input type="text" name="first_name" required
                                       class="w-full px-4 py-2.5 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Last Name</label>
                                <input type="text" name="last_name" required
                                       class="w-full px-4 py-2.5 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
                            <input type="email" name="email" required
                                   class="w-full px-4 py-2.5 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone Number</label>
                            <input type="tel" name="phone" required placeholder="+256700000000"
                                   class="w-full px-4 py-2.5 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">I am a</label>
                            <select name="role" required
                                    class="w-full px-4 py-2.5 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm">
                                <option value="farmer">Farmer</option>
                                <option value="buyer">Buyer</option>
                                <option value="cooperative_admin">Cooperative Admin</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password</label>
                            <input type="password" name="password" required
                                   class="w-full px-4 py-2.5 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm"
                                   placeholder="Min 8 chars, uppercase, number, special char">
                        </div>
                        <div class="flex items-start gap-2">
                            <input type="checkbox" required class="mt-1 rounded border-gray-300 text-primary-600">
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                I agree to the <a href="#" class="text-primary-600">Terms of Service</a> and <a href="#" class="text-primary-600">Privacy Policy</a>
                            </span>
                        </div>
                        <button type="submit" class="w-full py-2.5 bg-primary-600 text-white rounded-lg font-medium hover:bg-primary-700 transition-colors">
                            Create Account
                        </button>
                    </form>
                    
                    <div class="mt-4 text-center">
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Already have an account? 
                            <a href="/login" onclick="event.preventDefault(); router.navigate('/login');" class="text-primary-600 font-medium hover:underline">Sign in</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Experts Page
async function ExpertsPage() {
    try {
        const data = await API.get('experts?page=1&per_page=12');
        const experts = data.data;
        
        return `
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Agricultural Experts</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Consult with verified agricultural specialists</p>
                    </div>
                    <button onclick="router.navigate('/questions')" class="px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700">
                        <i class="fas fa-question-circle mr-1"></i> Ask a Question
                    </button>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    ${(experts.items || []).map(e => `
                        <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 p-5 card-hover">
                            <div class="flex items-start gap-4">
                                <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(e.first_name + ' ' + e.last_name)}&background=16a34a&color=fff" 
                                     class="w-14 h-14 rounded-full object-cover">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <h3 class="font-semibold text-gray-900 dark:text-white">${e.title || ''} ${e.first_name} ${e.last_name}</h3>
                                        ${e.is_verified ? '<i class="fas fa-check-circle text-blue-500 text-xs" title="Verified"></i>' : ''}
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">${e.institution || ''}</p>
                                    <div class="flex flex-wrap gap-1 mt-2">
                                        ${(e.specializations || []).slice(0, 3).map(s => `
                                            <span class="px-2 py-0.5 bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 text-[10px] rounded-full">${s}</span>
                                        `).join('')}
                                    </div>
                                </div>
                            </div>
                            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-slate-700 flex items-center justify-between">
                                <div class="flex items-center gap-1 text-amber-500">
                                    <i class="fas fa-star text-xs"></i>
                                    <span class="text-sm font-medium">${e.rating || '5.0'}</span>
                                    <span class="text-xs text-gray-400">(${e.total_consultations || 0} consultations)</span>
                                </div>
                                <span class="text-sm font-semibold text-primary-600">UGX ${(e.consultation_fee || 0).toLocaleString()}</span>
                            </div>
                            <button onclick="router.navigate('/consultations')" class="w-full mt-3 py-2 bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 rounded-lg text-sm font-medium hover:bg-primary-100 dark:hover:bg-primary-900/40 transition-colors">
                                Book Consultation
                            </button>
                        </div>
                    `).join('')}
                </div>
                
                ${renderPagination(experts, 'experts')}
            </div>
        `;
    } catch (err) {
        return errorPage(err.message);
    }
}

// Profile Page
function ProfilePage() {
    const user = store.getState().user;
    
    return `
        <div class="max-w-2xl mx-auto">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">My Profile</h2>
            
            <div class="bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 p-6">
                <div class="flex items-center gap-4 mb-6">
                    <img src="${user?.avatar || 'https://ui-avatars.com/api/?name=' + encodeURIComponent((user?.first_name || '') + ' ' + (user?.last_name || '')) + '&background=16a34a&color=fff'}" 
                         class="w-20 h-20 rounded-full object-cover border-4 border-primary-100 dark:border-primary-900">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">${user?.first_name || ''} ${user?.last_name || ''}</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 capitalize">${(user?.role_display || user?.role_name || '').replace('_', ' ')}</p>
                        <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 text-xs rounded-full">
                            <i class="fas fa-check-circle"></i> Active
                        </span>
                    </div>
                </div>
                
                <form onsubmit="handleProfileUpdate(event)" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">First Name</label>
                            <input type="text" name="first_name" value="${user?.first_name || ''}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Last Name</label>
                            <input type="text" name="last_name" value="${user?.last_name || ''}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
                        <input type="email" value="${user?.email || ''}" disabled
                               class="w-full px-4 py-2 border border-gray-200 dark:border-slate-600 rounded-lg bg-gray-50 dark:bg-slate-800 text-gray-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone</label>
                        <input type="tel" name="phone" value="${user?.phone || ''}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Bio</label>
                        <textarea name="bio" rows="3"
                                  class="w-full px-4 py-2 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white text-sm"></textarea>
                    </div>
                    <button type="submit" class="px-6 py-2 bg-primary-600 text-white rounded-lg font-medium hover:bg-primary-700">
                        Save Changes
                    </button>
                </form>
            </div>
        </div>
    `;
}

// Placeholder pages
function errorPage(message) {
    return `
        <div class="flex flex-col items-center justify-center py-16">
            <div class="w-20 h-20 rounded-full bg-red-50 dark:bg-red-900/20 flex items-center justify-center mb-4">
                <i class="fas fa-exclamation-triangle text-3xl text-red-500"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Something went wrong</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">${message}</p>
            <button onclick="router.navigate('/')" class="px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700">
                Go to Dashboard
            </button>
        </div>
    `;
}

function LoadingPage() {
    return `
        <div class="flex items-center justify-center py-20">
            <div class="text-center">
                <div class="spinner mx-auto mb-4"></div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Loading...</p>
            </div>
        </div>
    `;
}

function ComingSoonPage(title) {
    return `
        <div class="flex flex-col items-center justify-center py-16">
            <div class="w-20 h-20 rounded-full bg-primary-50 dark:bg-primary-900/20 flex items-center justify-center mb-4">
                <i class="fas fa-hammer text-3xl text-primary-500"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">${title}</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">This feature is coming soon.</p>
        </div>
    `;
}

// ===== Page Renderer =====
async function renderPage(pageName, params = {}) {
    const app = document.getElementById('app');
    
    // Show loading state
    app.innerHTML = renderLayout(LoadingPage());
    
    let content;
    try {
        switch (pageName) {
            case 'Dashboard': content = await DashboardPage(); break;
            case 'Farmers': content = await FarmersPage(); break;
            case 'FarmerDetail': content = ComingSoonPage('Farmer Profile'); break;
            case 'Farms': content = ComingSoonPage('Farms'); break;
            case 'Crops': content = ComingSoonPage('Crops'); break;
            case 'Marketplace': content = await MarketplacePage(); break;
            case 'ProductDetail': content = ComingSoonPage('Product Details'); break;
            case 'Orders': content = ComingSoonPage('Orders'); break;
            case 'Experts': content = await ExpertsPage(); break;
            case 'Questions': content = ComingSoonPage('Ask an Expert'); break;
            case 'Consultations': content = ComingSoonPage('Consultations'); break;
            case 'Knowledge': content = await KnowledgePage(); break;
            case 'ArticleDetail': content = ComingSoonPage('Article'); break;
            case 'Weather': content = await WeatherPage(); break;
            case 'Messages': content = ComingSoonPage('Messages'); break;
            case 'Subscription': content = ComingSoonPage('Subscription'); break;
            case 'Profile': content = ProfilePage(); break;
            case 'Reports': content = ComingSoonPage('Reports'); break;
            case 'Users': content = ComingSoonPage('Users'); break;
            case 'SMS': content = ComingSoonPage('SMS Management'); break;
            case 'Login': content = LoginPage(); break;
            case 'Register': content = RegisterPage(); break;
            default: content = errorPage('Page not found');
        }
    } catch (err) {
        console.error('Page render error:', err);
        content = errorPage(err.message);
    }
    
    app.innerHTML = renderLayout(content);
    
    // Update page title
    const route = Object.values(router.routes).find(r => r.page === pageName);
    if (route) {
        document.getElementById('page-title').textContent = route.title;
        document.title = `${route.title} - Uganda Agricultural Platform`;
    }
    
    // Load dashboard extras
    if (pageName === 'Dashboard') {
        loadDashboardExtras();
    }
}

async function loadDashboardExtras() {
    try {
        const articles = await API.get('articles/featured?limit=3');
        const container = document.getElementById('dashboard-articles');
        if (container && articles.data) {
            container.innerHTML = articles.data.map(a => `
                <div class="flex gap-3 cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-700/50 p-2 rounded-lg transition-colors"
                     onclick="router.navigate('/articles/${a.slug}')">
                    <div class="w-12 h-12 rounded-lg bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-book-open text-primary-600 text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-white line-clamp-1">${a.title}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">${a.category_name}</p>
                    </div>
                </div>
            `).join('');
        }
    } catch (e) {
        console.error('Failed to load dashboard articles:', e);
    }
}

// ===== Event Handlers =====
async function handleLogin(event) {
    event.preventDefault();
    const form = event.target;
    const data = {
        email_or_phone: form.email_or_phone.value,
        password: form.password.value,
    };
    
    try {
        const response = await API.post('auth/login', data);
        store.login(response.data.user, response.data.token);
        Toast.show('Login successful!');
        router.navigate('/');
    } catch (err) {
        Toast.show(err.message || 'Login failed', 'error');
    }
}

async function handleRegister(event) {
    event.preventDefault();
    const form = event.target;
    const data = {
        first_name: form.first_name.value,
        last_name: form.last_name.value,
        email: form.email.value,
        phone: form.phone.value,
        password: form.password.value,
        role: form.role.value,
    };
    
    try {
        await API.post('auth/register', data);
        Toast.show('Registration successful! Please login.');
        router.navigate('/login');
    } catch (err) {
        Toast.show(err.message || 'Registration failed', 'error');
    }
}

function handleLogout() {
    store.logout();
    Toast.show('Logged out successfully');
    router.navigate('/');
}

async function handleProfileUpdate(event) {
    event.preventDefault();
    const form = event.target;
    const data = {
        first_name: form.first_name.value,
        last_name: form.last_name.value,
        phone: form.phone.value,
        bio: form.bio.value,
    };
    
    try {
        await API.put('users/profile', data);
        Toast.show('Profile updated successfully');
    } catch (err) {
        Toast.show(err.message || 'Update failed', 'error');
    }
}

async function searchFarmers(query) {
    if (query.length < 2) return;
    // Debounced search implementation would go here
}

function loadChart() {
    // Chart update logic
}

// ===== Initialization =====
document.addEventListener('DOMContentLoaded', () => {
    // Check for stored user
    const storedUser = localStorage.getItem('user');
    if (storedUser) {
        try {
            store.setState({ user: JSON.parse(storedUser) });
        } catch (e) {
            console.error('Failed to parse stored user');
        }
    }
    
    // Handle initial route
    router.handleRoute();
    
    // Make globals available
    window.store = store;
    window.router = router;
    window.API = API;
    window.Toast = Toast;
});

// Handle link clicks
document.addEventListener('click', (e) => {
    const link = e.target.closest('a[href^="/"]');
    if (link && !link.hasAttribute('onclick')) {
        e.preventDefault();
        router.navigate(link.getAttribute('href'));
    }
});