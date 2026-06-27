<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Todo App - Manage Your Tasks</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
            integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo="
            crossorigin="anonymous"></script>
    <!-- Firebase SDKs (compat mode for easier migration) -->
    <script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-database-compat.js"></script>

    <style>
        :root {
            --bg: #f0f4f8;
            --card-bg: #ffffff;
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --primary-light: #eef2ff;
            --text: #1e293b;
            --text-secondary: #64748b;
            --text-light: #94a3b8;
            --border: #e2e8f0;
            --danger: #ef4444;
            --danger-hover: #dc2626;
            --danger-light: #fef2f2;
            --success: #10b981;
            --success-light: #ecfdf5;
            --warning: #f59e0b;
            --warning-light: #fffbeb;
            --info: #3b82f6;
            --info-light: #eff6ff;
            --shadow-sm: 0 1px 2px rgba(0,0,0,0.05);
            --shadow: 0 1px 3px rgba(0,0,0,0.1),0 1px 2px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.07),0 2px 4px rgba(0,0,0,0.06);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1),0 4px 6px rgba(0,0,0,0.05);
            --shadow-xl: 0 20px 25px rgba(0,0,0,0.1),0 10px 10px rgba(0,0,0,0.04);
            --radius-sm: 8px;
            --radius: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --transition: 0.2s cubic-bezier(0.4,0,0.2,1);
            --transition-slow: 0.35s cubic-bezier(0.4,0,0.2,1);
        }

        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family:'Inter','Segoe UI',system-ui,-apple-system,sans-serif;
            background: linear-gradient(135deg,#f0f4ff 0%,#f8fafc 30%,#f0f4f8 60%,#faf5ff 100%);
            background-attachment:fixed;
            min-height:100vh;
            color:var(--text);
            line-height:1.6;
            -webkit-font-smoothing:antialiased;
        }
        body::before {
            content:'';
            position:fixed;
            top:-50%; left:-50%;
            width:200%; height:200%;
            background: radial-gradient(ellipse at 20% 20%, rgba(99,102,241,0.04) 0%, transparent 50%),
                        radial-gradient(ellipse at 80% 60%, rgba(139,92,246,0.04) 0%, transparent 50%),
                        radial-gradient(ellipse at 50% 80%, rgba(59,130,246,0.03) 0%, transparent 50%);
            z-index:0; pointer-events:none;
            animation:bgFloat 20s ease-in-out infinite;
        }
        @keyframes bgFloat {
            0%,100% { transform:translate(0,0); }
            33% { transform:translate(1%,-0.5%); }
            66% { transform:translate(-0.5%,1%); }
        }

        .app-wrapper {
            position:relative; z-index:1;
            max-width:700px; margin:0 auto;
            padding:20px 16px 40px;
        }

        .app-header { text-align:center; margin-bottom:28px; padding-top:10px; }
        .logo-icon {
            display:inline-flex; align-items:center; justify-content:center;
            width:56px; height:56px;
            background: linear-gradient(135deg,var(--primary),#8b5cf6);
            border-radius:var(--radius-lg); margin-bottom:14px;
            box-shadow:0 8px 24px rgba(99,102,241,0.3);
            animation:logoPulse 3s ease-in-out infinite;
        }
        @keyframes logoPulse {
            0%,100% { box-shadow:0 8px 24px rgba(99,102,241,0.3); }
            50% { box-shadow:0 12px 32px rgba(99,102,241,0.45); }
        }
        .logo-icon i { font-size:26px; color:#fff; }
        .app-header h1 { font-size:28px; font-weight:700; color:var(--text); letter-spacing:-0.5px; margin:0; }
        .app-header .subtitle { font-size:14px; color:var(--text-secondary); margin-top:2px; font-weight:400; }

        .stats-bar { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-bottom:22px; }
        .stat-chip {
            background:var(--card-bg); border:1px solid var(--border); border-radius:50px;
            padding:8px 16px; font-size:13px; font-weight:500; color:var(--text-secondary);
            box-shadow:var(--shadow-sm); transition:var(--transition);
            display:flex; align-items:center; gap:6px; cursor:default;
        }
        .stat-chip i { font-size:12px; opacity:0.7; }
        .stat-chip.total i { color:var(--primary); }
        .stat-chip.ongoing i { color:var(--info); }
        .stat-chip.completed i { color:var(--success); }
        .stat-chip.todo-stat i { color:var(--warning); }
        .stat-chip .count { font-weight:700; color:var(--text); font-size:15px; }

        .card {
            background:var(--card-bg); border-radius:var(--radius-xl);
            padding:22px 24px; margin-bottom:18px;
            box-shadow:var(--shadow-md); border:1px solid var(--border);
            transition:var(--transition-slow);
        }
        .card:hover { box-shadow:var(--shadow-lg); }
        .add-todo-card {
            border:2px dashed var(--border); background:#fafbfc;
            transition:var(--transition-slow);
        }
        .add-todo-card:focus-within {
            border-color:var(--primary); background:#fff;
            box-shadow:var(--shadow-lg),0 0 0 4px rgba(99,102,241,0.06);
        }
        .form-row { display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; }
        .input-group { flex:1; min-width:180px; }
        .input-group label, .form-group label {
            display:block; font-size:12px; font-weight:600; text-transform:uppercase;
            letter-spacing:0.5px; color:var(--text-secondary); margin-bottom:5px;
        }
        .input-group input, .form-group input, .form-group select, .form-group textarea {
            width:100%; padding:11px 14px; border:2px solid var(--border);
            border-radius:var(--radius); font-size:15px; transition:var(--transition);
            background:#fff; color:var(--text); font-family:inherit;
        }
        .input-group input:focus, .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline:none; border-color:var(--primary);
            box-shadow:0 0 0 3px rgba(99,102,241,0.08);
        }
        .input-group input::placeholder { color:var(--text-light); }

        .btn {
            display:inline-flex; align-items:center; gap:7px;
            padding:11px 20px; border-radius:var(--radius); font-weight:600;
            font-size:14px; border:none; cursor:pointer; transition:var(--transition);
            font-family:inherit; white-space:nowrap; letter-spacing:0.2px;
            position:relative; overflow:hidden;
        }
        .btn:active { transform:scale(0.96); }
        .btn::after {
            content:''; position:absolute; inset:0;
            background:rgba(255,255,255,0); transition:var(--transition); border-radius:inherit;
        }
        .btn:hover::after { background:rgba(255,255,255,0.15); }
        .btn:active::after { background:rgba(0,0,0,0.1); }
        .btn-primary {
            background:linear-gradient(135deg,var(--primary),#5b5ff3); color:#fff;
            box-shadow:0 4px 14px rgba(99,102,241,0.3);
        }
        .btn-primary:hover { box-shadow:0 6px 20px rgba(99,102,241,0.4); transform:translateY(-1px); }
        .btn-sm { padding:7px 13px; font-size:12px; border-radius:6px; gap:4px; }
        .btn-outline { background:#fff; border:2px solid var(--border); color:var(--text-secondary); }
        .btn-outline:hover { border-color:#cbd5e1; background:#f8fafc; color:var(--text); }
        .btn-danger { background:#fff; border:2px solid #fecaca; color:var(--danger); }
        .btn-danger:hover { background:var(--danger-light); border-color:var(--danger); }
        .btn-ghost { background:#f1f5f9; border:none; color:var(--text-secondary); }
        .btn-ghost:hover { background:#e2e8f0; color:var(--text); }

        .filter-tabs {
            display:flex; gap:6px; flex-wrap:wrap; margin-bottom:18px;
            padding:4px; background:var(--card-bg); border-radius:var(--radius);
            box-shadow:var(--shadow-sm); border:1px solid var(--border);
        }
        .filter-tab {
            flex:1; min-width:60px; padding:10px 14px; border-radius:8px;
            font-weight:600; font-size:13px; cursor:pointer; border:none;
            background:transparent; color:var(--text-secondary); transition:var(--transition);
            text-align:center; font-family:inherit; letter-spacing:0.2px; white-space:nowrap;
        }
        .filter-tab:hover { background:#f1f5f9; color:var(--text); }
        .filter-tab.active { background:var(--primary); color:#fff; box-shadow:var(--shadow-md); }
        .filter-tab .tab-count { font-size:11px; opacity:0.8; margin-left:3px; }

        .todos-container { display:flex; flex-direction:column; gap:10px; }
        .todo-card {
            background:var(--card-bg); border-radius:var(--radius-lg);
            padding:16px 20px; box-shadow:var(--shadow);
            border:1px solid var(--border); border-left:5px solid var(--border);
            transition:var(--transition-slow); cursor:default; position:relative;
            animation:slideIn 0.4s ease-out; display:flex; gap:14px; align-items:flex-start;
        }
        @keyframes slideIn { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }
        .todo-card:hover { box-shadow:var(--shadow-lg); transform:translateY(-2px); border-left-width:7px; }
        .todo-card.status-todo { border-left-color:var(--warning); }
        .todo-card.status-ongoing { border-left-color:var(--info); }
        .todo-card.status-complete { border-left-color:var(--success); background:#fafdfc; }

        .todo-checkbox {
            flex-shrink:0; margin-top:2px; width:22px; height:22px;
            border-radius:50%; border:2px solid #cbd5e1;
            display:flex; align-items:center; justify-content:center;
            cursor:pointer; transition:var(--transition); background:#fff; font-size:11px; color:transparent;
        }
        .todo-card.status-complete .todo-checkbox { background:var(--success); border-color:var(--success); color:#fff; }
        .todo-checkbox:hover { border-color:var(--primary); box-shadow:0 0 0 4px rgba(99,102,241,0.08); }
        .todo-card.status-complete .todo-checkbox:hover { border-color:#059669; box-shadow:0 0 0 4px rgba(16,185,129,0.1); }
        .todo-content { flex:1; min-width:0; }
        .todo-title {
            font-weight:600; font-size:16px; color:var(--text);
            margin:0 0 2px; word-break:break-word; transition:var(--transition);
        }
        .todo-card.status-complete .todo-title { text-decoration:line-through; color:var(--text-light); }
        .todo-description {
            font-size:13px; color:var(--text-secondary); margin:0 0 8px;
            word-break:break-word; display:-webkit-box; -webkit-line-clamp:2;
            -webkit-box-orient:vertical; overflow:hidden; line-height:1.5;
        }
        .todo-meta { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
        .badge {
            display:inline-flex; align-items:center; gap:4px;
            padding:4px 10px; border-radius:20px; font-size:11px; font-weight:600;
            letter-spacing:0.3px; text-transform:uppercase;
        }
        .badge-todo { background:var(--warning-light); color:#92400e; }
        .badge-ongoing { background:var(--info-light); color:#1e40af; }
        .badge-complete { background:var(--success-light); color:#065f46; }

        .todo-actions {
            display:flex; gap:6px; flex-shrink:0; flex-wrap:wrap; align-items:center;
        }
        .todo-status-select {
            padding:5px 8px; border-radius:6px; border:2px solid var(--border);
            font-size:12px; font-weight:500; background:#fff; color:var(--text);
            cursor:pointer; transition:var(--transition);
        }
        .todo-status-select:focus {
            outline:none; border-color:var(--primary);
            box-shadow:0 0 0 3px rgba(99,102,241,0.1);
        }

        .empty-state { text-align:center; padding:50px 20px; color:var(--text-light); }
        .empty-state i { font-size:56px; display:block; margin-bottom:14px; opacity:0.5; }
        .empty-state h3 { font-weight:600; font-size:18px; color:var(--text-secondary); margin-bottom:4px; }
        .empty-state p { font-size:14px; }

        .loading-spinner { display:flex; align-items:center; justify-content:center; padding:40px; }
        .spinner {
            width:36px; height:36px; border:3px solid var(--border);
            border-top-color:var(--primary); border-radius:50%; animation:spin 0.7s linear infinite;
        }
        @keyframes spin { to { transform:rotate(360deg); } }

        .modal-overlay {
            position:fixed; inset:0; background:rgba(15,23,42,0.5);
            backdrop-filter:blur(4px); -webkit-backdrop-filter:blur(4px);
            z-index:1000; display:flex; align-items:center; justify-content:center;
            animation:fadeIn 0.2s ease-out; padding:16px;
        }
        @keyframes fadeIn { from { opacity:0; } to { opacity:1; } }
        .modal-dialog {
            background:#fff; border-radius:var(--radius-xl); padding:28px 26px;
            width:100%; max-width:480px; box-shadow:var(--shadow-xl);
            animation:modalPop 0.3s cubic-bezier(0.175,0.885,0.32,1.275);
        }
        @keyframes modalPop {
            from { opacity:0; transform:scale(0.9) translateY(20px); }
            to { opacity:1; transform:scale(1) translateY(0); }
        }
        .modal-dialog h2 { font-size:20px; font-weight:700; margin-bottom:6px; color:var(--text); letter-spacing:-0.3px; }
        .modal-subtitle { font-size:13px; color:var(--text-secondary); margin-bottom:18px; }
        .form-group { margin-bottom:14px; }
        .form-group label { display:block; font-weight:600; font-size:13px; margin-bottom:4px; color:var(--text); letter-spacing:0.2px; }
        .checkbox-group {
            display:flex; align-items:center; gap:8px;
            background:#f8fafc; padding:10px 14px; border-radius:var(--radius-sm);
            border:2px solid var(--border); margin-top:4px;
        }
        .modal-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:20px; flex-wrap:wrap; }

        .toast-container {
            position:fixed; top:20px; right:20px; z-index:2000;
            display:flex; flex-direction:column; gap:8px; pointer-events:none;
        }
        .toast {
            pointer-events:auto; padding:13px 18px; border-radius:var(--radius);
            font-weight:500; font-size:14px; color:#fff; box-shadow:var(--shadow-lg);
            animation:toastIn 0.4s cubic-bezier(0.175,0.885,0.32,1.275);
            max-width:380px; display:flex; align-items:center; gap:9px;
        }
        @keyframes toastIn { from { opacity:0; transform:translateX(60px); } to { opacity:1; transform:translateX(0); } }
        .toast.toast-out { animation:toastOut 0.3s ease-in forwards; }
        @keyframes toastOut { to { opacity:0; transform:translateX(60px); } }
        .toast-success { background:#059669; }
        .toast-error { background:#dc2626; }
        .toast-info { background:#3b82f6; }

        @media (max-width:600px) {
            .app-wrapper { padding:12px 10px 30px; }
            .app-header h1 { font-size:24px; }
            .card { padding:16px; }
            .todo-card { padding:14px; gap:10px; flex-wrap:wrap; }
            .todo-actions { width:100%; justify-content:flex-end; margin-top:6px; }
            .add-todo-card .form-row { flex-direction:column; }
            .add-todo-card .btn { width:100%; justify-content:center; }
            .filter-tabs { gap:3px; }
            .filter-tab { padding:8px 10px; font-size:12px; }
            .stats-bar { gap:6px; }
            .stat-chip { padding:6px 12px; font-size:11px; }
            .modal-dialog { padding:20px 16px; margin:10px; }
            .toast-container { top:10px; right:10px; left:10px; }
            .toast { max-width:100%; font-size:13px; }
        }
        @media (max-width:380px) {
            .todo-title { font-size:14px; }
            .btn-sm { padding:5px 8px; font-size:10px; }
            .badge { font-size:10px; padding:3px 7px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration:0.01ms !important; transition-duration:0.01ms !important; }
        }
    </style>
</head>
<body>
<div class="app-wrapper">
    <header class="app-header">
        <div class="logo-icon"><i class="fa-solid fa-check-double"></i></div>
        <h1>Todo Master</h1>
        <p class="subtitle">Stay organized, stay productive</p>
    </header>

    <div class="stats-bar" id="statsBar">
        <div class="stat-chip total"><i class="fa-solid fa-list-check"></i> Total: <span class="count" id="statTotal">0</span></div>
        <div class="stat-chip todo-stat"><i class="fa-solid fa-circle"></i> Todo: <span class="count" id="statTodo">0</span></div>
        <div class="stat-chip ongoing"><i class="fa-solid fa-spinner"></i> Ongoing: <span class="count" id="statOngoing">0</span></div>
        <div class="stat-chip completed"><i class="fa-solid fa-circle-check"></i> Done: <span class="count" id="statCompleted">0</span></div>
    </div>

    <div class="card add-todo-card">
        <form id="addTodoForm" autocomplete="off">
            <div class="form-row">
                <div class="input-group">
                    <label for="todoTitle"><i class="fa-solid fa-pen"></i> Title *</label>
                    <input type="text" id="todoTitle" placeholder="What needs to be done?" required maxlength="200">
                </div>
                <div class="input-group">
                    <label for="todoDesc"><i class="fa-solid fa-align-left"></i> Description</label>
                    <input type="text" id="todoDesc" placeholder="Add some details... (optional)" maxlength="500">
                </div>
                <button type="submit" class="btn btn-primary" id="addBtn">
                    <i class="fa-solid fa-plus"></i> Add Todo
                </button>
            </div>
        </form>
    </div>

    <div class="filter-tabs" id="filterTabs">
        <button class="filter-tab active" data-filter="all"><i class="fa-solid fa-layer-group"></i> All <span class="tab-count" id="countAll">0</span></button>
        <button class="filter-tab" data-filter="todo"><i class="fa-solid fa-circle"></i> Todo <span class="tab-count" id="countTodo">0</span></button>
        <button class="filter-tab" data-filter="ongoing"><i class="fa-solid fa-spinner"></i> Ongoing <span class="tab-count" id="countOngoing">0</span></button>
        <button class="filter-tab" data-filter="complete"><i class="fa-solid fa-circle-check"></i> Done <span class="tab-count" id="countComplete">0</span></button>
    </div>

    <div class="todos-container" id="todosContainer">
        <div class="loading-spinner" id="loadingSpinner"><div class="spinner"></div></div>
    </div>
</div>

<div class="modal-overlay" id="editModal" style="display:none;">
    <div class="modal-dialog">
        <h2><i class="fa-solid fa-pen-to-square"></i> Edit Todo</h2>
        <p class="modal-subtitle">Update the details of your task</p>
        <form id="editForm" autocomplete="off">
            <input type="hidden" id="editTodoId">
            <div class="form-group">
                <label for="editTitle">Title *</label>
                <input type="text" id="editTitle" required maxlength="200">
            </div>
            <div class="form-group">
                <label for="editDescription">Description</label>
                <textarea id="editDescription" rows="3" maxlength="500" placeholder="Add details..."></textarea>
            </div>
            <div class="form-group">
                <label for="editStatus">Status</label>
                <select id="editStatus">
                    <option value="todo">📋 Todo</option>
                    <option value="ongoing">🔄 Ongoing</option>
                    <option value="complete">✅ Complete</option>
                </select>
            </div>
            <div class="form-group">
                <label>Completed</label>
                <div class="checkbox-group">
                    <input type="checkbox" id="editIsCompleted">
                    <span>Mark as completed</span>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" id="cancelEditBtn">
                    <i class="fa-solid fa-xmark"></i> Cancel
                </button>
                <button type="submit" class="btn btn-primary" id="saveEditBtn">
                    <i class="fa-solid fa-floppy-disk"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="deleteModal" style="display:none;">
    <div class="modal-dialog" style="max-width:400px; text-align:center;">
        <div style="font-size:48px; margin-bottom:10px;">🗑️</div>
        <h2>Delete Todo?</h2>
        <p class="modal-subtitle" style="margin-bottom:6px;">This action cannot be undone.</p>
        <p style="font-weight:600; color:var(--text);" id="deleteTodoTitle">-</p>
        <div class="modal-actions" style="justify-content:center;">
            <button type="button" class="btn btn-ghost" id="cancelDeleteBtn">
                <i class="fa-solid fa-xmark"></i> Cancel
            </button>
            <button type="button" class="btn btn-danger" id="confirmDeleteBtn" style="background:#ef4444;color:#fff;border:none;">
                <i class="fa-solid fa-trash"></i> Delete
            </button>
        </div>
    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script>

    const firebaseConfig = {
    apiKey:            "{{ config('firebase.api_key') }}",
    authDomain:        "{{ config('firebase.auth_domain') }}",
    databaseURL:       "{{ config('firebase.database_url') }}",
    projectId:         "{{ config('firebase.project_id') }}",
    storageBucket:     "{{ config('firebase.storage_bucket') }}",
    messagingSenderId: "{{ config('firebase.messaging_sender_id') }}",
    appId:             "{{ config('firebase.app_id') }}",
    measurementId:     "{{ config('firebase.measurement_id') }}"
   };

    // Initialize Firebase
    firebase.initializeApp(firebaseConfig);
    const database = firebase.database();

    $(function() {
        let todos = [];
        let currentFilter = 'all';
        let deleteTargetId = null;
        const csrfToken = $('meta[name="csrf-token"]').attr('content') || '';

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            }
        });

        function showToast(message, type = 'info') {
            const icons = { success: 'fa-circle-check', error: 'fa-circle-exclamation', info: 'fa-circle-info' };
            const $toast = $(`<div class="toast toast-${type}"><i class="fa-solid ${icons[type] || icons.info}"></i> ${message}</div>`);
            $('#toastContainer').append($toast);
            setTimeout(() => {
                $toast.addClass('toast-out');
                $toast.on('animationend', function() { $(this).remove(); });
            }, 3200);
        }

        function showLoading() { $('#todosContainer').empty(); $('#loadingSpinner').show(); }
        function hideLoading() { $('#loadingSpinner').hide(); }

        function updateStats() {
            const total = todos.length;
            const todoCount = todos.filter(t => t.status === 'todo').length;
            const ongoingCount = todos.filter(t => t.status === 'ongoing').length;
            const completedCount = todos.filter(t => t.status === 'complete').length;
            $('#statTotal').text(total);
            $('#statTodo').text(todoCount);
            $('#statOngoing').text(ongoingCount);
            $('#statCompleted').text(completedCount);
            $('#countAll').text(total);
            $('#countTodo').text(todoCount);
            $('#countOngoing').text(ongoingCount);
            $('#countComplete').text(completedCount);
        }

        function getFilteredTodos() {
            return currentFilter === 'all' ? todos : todos.filter(t => t.status === currentFilter);
        }

        function statusBadgeHTML(status) {
            const map = {
                'todo': '<span class="badge badge-todo"><i class="fa-solid fa-circle"></i> Todo</span>',
                'ongoing': '<span class="badge badge-ongoing"><i class="fa-solid fa-spinner"></i> Ongoing</span>',
                'complete': '<span class="badge badge-complete"><i class="fa-solid fa-circle-check"></i> Done</span>',
            };
            return map[status] || map['todo'];
        }

        function escapeHTML(str) { return $('<div>').text(str).html(); }

        function renderTodos() {
            hideLoading();
            const filtered = getFilteredTodos();
            const $container = $('#todosContainer');

            if (filtered.length === 0) {
                const emptyMessages = {
                    'all': { icon: 'fa-clipboard-list', title: 'No todos yet', desc: 'Add your first task above!' },
                    'todo': { icon: 'fa-circle', title: 'No todo tasks', desc: 'All caught up! 🎉' },
                    'ongoing': { icon: 'fa-spinner', title: 'No ongoing tasks', desc: 'Nothing in progress right now.' },
                    'complete': { icon: 'fa-circle-check', title: 'No completed tasks', desc: 'Keep pushing forward!' },
                };
                const msg = emptyMessages[currentFilter] || emptyMessages['all'];
                $container.html(`<div class="empty-state"><i class="fa-solid ${msg.icon}"></i><h3>${msg.title}</h3><p>${msg.desc}</p></div>`);
                return;
            }

            let html = '';
            filtered.forEach((todo, index) => {
                const isComplete = todo.status === 'complete';
                const desc = todo.description || '';
                const truncatedDesc = desc.length > 100 ? desc.substring(0, 100) + '...' : desc;
                const descHTML = truncatedDesc ? `<p class="todo-description">${escapeHTML(truncatedDesc)}</p>` : '';

                const statusOptions = ['todo', 'ongoing', 'complete']
                    .map(s => `<option value="${s}" ${s === todo.status ? 'selected' : ''}>${s.charAt(0).toUpperCase() + s.slice(1)}</option>`)
                    .join('');

                html += `
                <div class="todo-card status-${escapeHTML(todo.status)}" style="animation-delay:${index * 0.05}s" data-id="${todo.id}">
                    <div class="todo-checkbox" onclick="window._toggleComplete(${todo.id})" title="Toggle complete">
                        ${isComplete ? '<i class="fa-solid fa-check"></i>' : ''}
                    </div>
                    <div class="todo-content">
                        <p class="todo-title">${escapeHTML(todo.title)}</p>
                        ${descHTML}
                        <div class="todo-meta">
                            ${statusBadgeHTML(todo.status)}
                        </div>
                    </div>
                    <div class="todo-actions">
                        <select class="todo-status-select" data-id="${todo.id}">
                            ${statusOptions}
                        </select>
                        <button class="btn btn-outline btn-sm" onclick="window._openEdit(${todo.id})" title="Edit">
                            <i class="fa-solid fa-pen-to-square"></i> Edit
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="window._confirmDelete(${todo.id})" title="Delete">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>`;
            });
            $container.html(html);
        }

  
        function startFirebaseListener() {
            const todosRef = database.ref('todos');

            todosRef.on('value', (snapshot) => {
                const firebaseData = snapshot.val();
                if (firebaseData) {
                    todos = Object.keys(firebaseData).map(id => ({
                        id: id,
                        ...firebaseData[id]
                    }));
                } else {
                    todos = [];
                }
                updateStats();
                renderTodos();
            }, (error) => {
                console.error('Firebase read error:', error);
                showToast('Real-time sync error. Please reload.', 'error');
            });
        }

        
        function createTodo(title, description) {
            return $.ajax({
                url: '/create',
                type: 'POST',
                data: JSON.stringify({ title, description }),
                contentType: 'application/json'
            });
        }

        function updateTodoAjax(id, payload) {
            return $.ajax({
                url: `/update/${id}`,
                type: 'PUT',
                data: JSON.stringify(payload),
                contentType: 'application/json'
            });
        }

        function updateStatusAjax(id, status) {
            return $.ajax({
                url: `/status/${id}`,
                type: 'PUT',
                data: JSON.stringify({ status }),
                contentType: 'application/json'
            });
        }

        function deleteTodoAjax(id) {
            return $.ajax({
                url: `/delete/${id}`,
                type: 'DELETE'
            });
        }

     
        function openEditModal(todo) {
            $('#editTodoId').val(todo.id);
            $('#editTitle').val(todo.title);
            $('#editDescription').val(todo.description || '');
            $('#editStatus').val(todo.status);
            $('#editIsCompleted').prop('checked', todo.is_completed || todo.status === 'complete');
            $('#editModal').css('display', 'flex');
            $('body').css('overflow', 'hidden');
            $('#editTitle').focus();
        }

        function closeEditModal() {
            $('#editModal').css('display', 'none');
            $('body').css('overflow', '');
            $('#editForm')[0].reset();
        }

        function openDeleteModal(todo) {
            deleteTargetId = todo.id;
            $('#deleteTodoTitle').text(todo.title);
            $('#deleteModal').css('display', 'flex');
            $('body').css('overflow', 'hidden');
        }

        function closeDeleteModal() {
            $('#deleteModal').css('display', 'none');
            $('body').css('overflow', '');
            deleteTargetId = null;
        }

       
        window._toggleComplete = function(id) {
            const todo = todos.find(t => t.id == id);
            if (!todo) return;
            const newStatus = todo.status === 'complete' ? 'todo' : 'complete';
            updateStatusAjax(id, newStatus)
                .done(res => showToast(res.message || 'Status changed!', 'success'))
                .fail(jqXHR => showToast('Error: ' + (jqXHR.responseJSON?.message || 'Status update failed'), 'error'));
        };

        window._openEdit = function(id) {
            const todo = todos.find(t => t.id == id);
            if (!todo) return;
            openEditModal(todo);
        };

        window._confirmDelete = function(id) {
            const todo = todos.find(t => t.id == id);
            if (!todo) return;
            openDeleteModal(todo);
        };

        window._retry = startFirebaseListener;

       
        $('#todosContainer').on('change', '.todo-status-select', function() {
            const id = $(this).data('id');
            const newStatus = $(this).val();
            const todo = todos.find(t => t.id == id);
            if (!todo || todo.status === newStatus) return;

            updateStatusAjax(id, newStatus)
                .done(res => showToast(res.message || 'Status changed!', 'success'))
                .fail(jqXHR => {
                    showToast('Error: ' + (jqXHR.responseJSON?.message || 'Status update failed'), 'error');
                    $(this).val(todo.status);
                });
        });

        
        $('#addTodoForm').on('submit', function(e) {
            e.preventDefault();
            const title = $('#todoTitle').val().trim();
            if (!title) { showToast('Please enter a title', 'error'); $('#todoTitle').focus(); return; }
            const description = $('#todoDesc').val().trim();
            const $btn = $('#addBtn').prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Adding...');
            createTodo(title, description)
                .done(res => {
                    showToast(res.message || 'Todo created!', 'success');
                    $('#todoTitle').val('');
                    $('#todoDesc').val('');
                    $('#todoTitle').focus();
                })
                .fail(jqXHR => showToast('Error: ' + (jqXHR.responseJSON?.message || 'Create failed'), 'error'))
                .always(() => $btn.prop('disabled', false).html('<i class="fa-solid fa-plus"></i> Add Todo'));
        });

        $('#editForm').on('submit', function(e) {
            e.preventDefault();
            const id = $('#editTodoId').val();
            const title = $('#editTitle').val().trim();
            const description = $('#editDescription').val().trim();
            const status = $('#editStatus').val();
            const isCompleted = $('#editIsCompleted').is(':checked') ? 1 : 0;
            if (!title) { showToast('Title is required', 'error'); return; }
            const $saveBtn = $('#saveEditBtn').prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Saving...');
            updateTodoAjax(id, { title, description, status, is_completed: isCompleted })
                .done(res => {
                    showToast(res.message || 'Todo updated!', 'success');
                    closeEditModal();
                })
                .fail(jqXHR => showToast('Error: ' + (jqXHR.responseJSON?.message || 'Update failed'), 'error'))
                .always(() => $saveBtn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk"></i> Save Changes'));
        });

        $('#confirmDeleteBtn').on('click', function() {
            if (!deleteTargetId) return;
            const $btn = $(this).prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Deleting...');
            deleteTodoAjax(deleteTargetId)
                .done(res => {
                    showToast(res.message || 'Todo deleted!', 'success');
                    closeDeleteModal();
                })
                .fail(jqXHR => showToast('Error: ' + (jqXHR.responseJSON?.message || 'Delete failed'), 'error'))
                .always(() => $btn.prop('disabled', false).html('<i class="fa-solid fa-trash"></i> Delete'));
        });

        $('#cancelEditBtn').on('click', closeEditModal);
        $('#cancelDeleteBtn').on('click', closeDeleteModal);
        $('#editModal').on('click', e => { if (e.target === e.currentTarget) closeEditModal(); });
        $('#deleteModal').on('click', e => { if (e.target === e.currentTarget) closeDeleteModal(); });

        $(document).on('keydown', e => {
            if (e.key === 'Escape') {
                if ($('#editModal').css('display') === 'flex') closeEditModal();
                if ($('#deleteModal').css('display') === 'flex') closeDeleteModal();
            }
        });

        $('#filterTabs').on('click', '.filter-tab', function() {
            const filter = $(this).data('filter');
            if (!filter || filter === currentFilter) return;
            $('.filter-tab').removeClass('active');
            $(this).addClass('active');
            currentFilter = filter;
            renderTodos();
        });

       
        startFirebaseListener();
    });
</script>
</body>
</html>