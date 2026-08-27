<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Northstar Workspace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #14213d;
            --teal: #1e6f75;
            --gold: #fca311;
            --paper: #f5f7fa;
            --line: #e3e8ef;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-width: 320px;
            background: var(--paper);
            color: var(--ink);
            font-family: 'DM Sans', sans-serif;
        }

        h1,
        h2,
        h3,
        h4,
        .brand {
            font-family: 'Space Grotesk', sans-serif;
        }

        .navbar {
            min-height: 68px;
            background: var(--ink);
        }

        .workspace {
            display: flex;
            min-height: calc(100vh - 68px);
        }

        .sidebar {
            flex: 0 0 240px;
            background: #fff;
            border-right: 1px solid var(--line);
            padding: 24px 14px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #637084;
            border-radius: 8px;
            margin-bottom: 5px;
            padding: 11px 13px;
        }

        .nav-link:hover,
        .nav-link.active {
            color: var(--ink);
            background: #edf5f5;
        }

        .nav-link.active {
            border-left: 3px solid var(--teal);
            font-weight: 700;
        }

        .content {
            min-width: 0;
            flex: 1;
            padding: 30px clamp(16px, 4vw, 48px);
            overflow-x: hidden;
        }

        .view {
            display: none;
            animation: appear .2s ease-out;
        }

        .view.active {
            display: block;
        }

        .hero {
            background: linear-gradient(120deg, var(--ink), var(--teal));
            color: #fff;
            border-radius: 12px;
            padding: clamp(24px, 5vw, 46px);
        }

        .hero-copy {
            max-width: 640px;
        }

        .metric {
            height: 100%;
            border: 0;
            border-top: 4px solid var(--gold);
        }

        .panel {
            border: 0;
            border-radius: 10px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        .table {
            min-width: 620px;
        }

        .table thead {
            background: #edf1f5;
        }

        .empty {
            padding: 40px 20px;
            text-align: center;
            color: #718096;
        }

        .section-head {
            display: flex;
            gap: 16px;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .section-head .form-control,
        .section-head .form-select {
            width: auto;
            min-width: 180px;
        }

        @keyframes appear {
            from {
                opacity: 0;
                transform: translateY(4px);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        @media (max-width: 767.98px) {
            .workspace {
                display: block;
            }

            .sidebar {
                display: none;
                border-right: 0;
                border-bottom: 1px solid var(--line);
                padding: 12px;
            }

            .sidebar.open {
                display: block;
            }

            .sidebar .nav {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 4px;
            }

            .sidebar .nav-link {
                margin: 0;
            }

            .content {
                padding: 20px 14px;
            }

            .hero {
                padding: 24px 20px;
            }

            .hero h1 {
                font-size: 2rem;
            }

            .section-head .form-control,
            .section-head .form-select {
                width: 100%;
            }
        }

        @media (min-width: 768px) {
            #menuToggle {
                display: none;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-dark px-3 px-md-4 d-flex justify-content-between">
        <div class="d-flex align-items-center gap-3"><button id="menuToggle" class="btn btn-outline-light btn-sm" aria-label="Toggle navigation">Menu</button><span class="navbar-brand brand fw-bold mb-0">NORTHSTAR <small class="text-info">WORKSPACE</small></span></div>
        <div id="sessionBar" class="d-none align-items-center gap-3 text-white"><span id="identity" class="small d-none d-md-inline"></span><button id="logoutButton" class="btn btn-outline-light btn-sm">Log out</button></div>
    </nav>

    <section id="authView" class="container" style="max-width:480px; margin:9vh auto;">
        <div class="card panel shadow-sm">
            <div class="card-body p-4 p-md-5">
                <p class="text-uppercase text-secondary small fw-bold mb-2">Secure workspace access</p>
                <h1 class="h2 mb-2">Welcome back.</h1>
                <p class="text-muted mb-4">Sign in to see the projects and tasks assigned to your company.</p>
                <form id="loginForm" novalidate><label class="form-label" for="email">Email</label><input id="email" name="email" type="email" class="form-control mb-3" autocomplete="email" required><label class="form-label" for="password">Password</label><input id="password" name="password" type="password" class="form-control mb-3" autocomplete="current-password" required><button class="btn btn-dark w-100" type="submit">Log in</button></form>
            </div>
        </div>
    </section>

    <div id="appView" class="workspace d-none">
        <aside id="sidebar" class="sidebar">
            <p class="text-uppercase text-secondary small fw-bold px-2 mb-3">Workspace</p>
            <nav class="nav flex-column"><a class="nav-link active" href="#overview" data-view="overview">Overview</a><a class="nav-link" href="#projects" data-view="projects">Projects</a><a class="nav-link" href="#tasks" data-view="tasks">Tasks</a><a id="peopleMenu" class="nav-link d-none" href="#people" data-view="people">People</a><a id="reportsMenu" class="nav-link" href="#reports" data-view="reports">Reports</a><a id="companyMenu" class="nav-link d-none" href="#company" data-view="company">Company</a></nav>
            <div class="border-top mt-4 pt-4 px-2"><small class="text-muted d-block">Company</small><strong id="companyName">--</strong><small id="companyRole" class="text-muted d-block mt-1">--</small></div>
        </aside>
        <main class="content">
            <section id="overviewView" class="view active">
                <div class="hero mb-4">
                    <div class="hero-copy">
                        <p class="text-warning text-uppercase small fw-bold mb-2">Project command center</p>
                        <h1 class="display-6 fw-bold">Make the next milestone visible.</h1>
                        <p class="lead mb-0 text-white-50">A focused workspace for projects, assignments, and the work that moves them forward.</p>
                    </div>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="card metric shadow-sm">
                            <div class="card-body"><small class="text-muted">Projects</small>
                                <h2 id="projectCount" class="display-6 mt-2">0</h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card metric shadow-sm">
                            <div class="card-body"><small class="text-muted">Tasks</small>
                                <h2 id="taskCount" class="display-6 mt-2">0</h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card metric shadow-sm">
                            <div class="card-body"><small class="text-muted">Company role</small>
                                <h2 id="roleDisplay" class="h3 mt-3">--</h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="card metric shadow-sm">
                            <div class="card-body"><small class="text-muted">Access</small>
                                <h2 class="h3 mt-3 text-success">Secure</h2>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card panel shadow-sm">
                    <div class="card-body">
                        <h2 class="h4">Your workspace</h2>
                        <p class="text-muted mb-0">Use the navigation to manage the records your role permits. Every view is limited to your company.</p>
                    </div>
                </div>
            </section>
            <section id="projectsView" class="view">
                <div class="section-head">
                    <div>
                        <p class="text-uppercase text-secondary small fw-bold mb-1">Delivery</p>
                        <h1 class="h2 mb-0">Projects</h1>
                    </div><button id="newProjectButton" class="btn btn-warning fw-bold" data-bs-toggle="modal" data-bs-target="#projectModal">+ New project</button>
                </div>
                <div class="card panel shadow-sm">
                    <div class="card-body">
                        <div class="table-wrap">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Project</th>
                                        <th>Status</th>
                                        <th>Tasks</th>
                                        <th>Created</th>
                                    </tr>
                                </thead>
                                <tbody id="projects"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
            <section id="tasksView" class="view">

                <div class="section-head">

                    <div>
                        <p class="text-uppercase text-secondary small fw-bold mb-1">
                            Execution
                        </p>

                        <h1 class="h2 mb-0">
                            Tasks
                        </h1>
                    </div>

                    <div class="d-flex flex-wrap gap-2">

                        <button
                            id="newTaskButton"
                            class="btn btn-warning fw-bold"
                            data-bs-toggle="modal"
                            data-bs-target="#taskModal">
                            + New Task
                        </button>

                        <select
                            id="taskStatus"
                            class="form-select">
                            <option value="">All statuses</option>
                            <option value="todo">To do</option>
                            <option value="in_progress">In progress</option>
                            <option value="done">Done</option>
                        </select>

                        <select
                            id="taskPriority"
                            class="form-select">
                            <option value="">All priorities</option>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>

                        <input
                            id="taskSearch"
                            class="form-control"
                            placeholder="Search tasks">

                    </div>

                </div>

                <div class="card panel shadow-sm">

                    <div class="card-body">

                        <div class="table-wrap">

                            <table class="table align-middle">

                                <thead>

                                    <tr>
                                        <th>Task</th>
                                        <th>Project</th>
                                        <th>Assignee</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Due Date</th>
                                        <th>Actions</th>
                                    </tr>

                                </thead>

                                <tbody id="tasks"></tbody>

                            </table>

                        </div>

                    </div>

                </div>

            </section>
            <section id="peopleView" class="view">
                <div class="section-head">
                    <div>
                        <p class="text-uppercase text-secondary small fw-bold mb-1">Access control</p>
                        <h1 class="h2 mb-0">People</h1>
                    </div><button class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#userModal">+ Add user</button>
                </div>
                <div class="card panel shadow-sm">
                    <div class="card-body">
                        <div class="table-wrap">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="users"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
            <section id="reportsView" class="view">
                <div class="section-head">
                    <div>
                        <p class="text-uppercase text-secondary small fw-bold mb-1">Visibility</p>
                        <h1 class="h2 mb-0">Reports</h1>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="card panel shadow-sm h-100">
                            <div class="card-body"><small class="text-muted">Project completion</small>
                                <div class="progress mt-3" style="height:12px">
                                    <div id="completionBar" class="progress-bar bg-success" style="width:0%"></div>
                                </div>
                                <p id="completionText" class="small text-muted mt-2 mb-0">No task data yet.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card panel shadow-sm h-100">
                            <div class="card-body"><small class="text-muted">Role permissions</small>
                                <ul id="permissionList" class="small mt-3 mb-0"></ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <section id="companyView" class="view">

                <div class="section-head">

                    <div>
                        <p class="text-uppercase text-secondary small fw-bold mb-1">
                            Workspace settings
                        </p>

                        <h1 class="h2 mb-0">
                            Company
                        </h1>
                    </div>

                    <button
                        id="newCompanyButton"
                        class="btn btn-warning fw-bold"
                        data-bs-toggle="modal"
                        data-bs-target="#companyCreateModal">
                        + Create Company
                    </button>

                </div>

                <div
                    class="card panel shadow-sm"
                    style="max-width:640px">

                    <div class="card-body">

                        <h5>
                            Current Company
                        </h5>

                        <p
                            id="currentCompanyName"
                            class="fs-5 fw-bold"></p>

                        <form id="companyForm">

                            <label
                                class="form-label"
                                for="companyEditName">
                                Company name
                            </label>

                            <div class="input-group">

                                <input
                                    id="companyEditName"
                                    name="name"
                                    class="form-control"
                                    required>

                                <button class="btn btn-dark">
                                    Save changes
                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </section>
        </main>
    </div>

    <div class="modal fade" id="projectModal" tabindex="-1">
        <div class="modal-dialog">
            <form id="projectForm" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create project</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body"><input name="name" class="form-control mb-3" placeholder="Project name" required><textarea name="description" class="form-control" placeholder="Project description"></textarea></div>
                <div class="modal-footer"><button class="btn btn-dark">Create project</button></div>
            </form>
        </div>
    </div>
    <div class="modal fade" id="userModal" tabindex="-1">
        <div class="modal-dialog">
            <form id="userForm" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add company user</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body"><input name="name" class="form-control mb-3" placeholder="Full name" required><input name="email" type="email" class="form-control mb-3" placeholder="Email" required><input name="password" type="password" class="form-control mb-3" placeholder="Temporary password" minlength="8" required><select name="role" class="form-select">
                        <option>Admin</option>
                        <option>Manager</option>
                        <option>Employee</option>
                    </select></div>
                <div class="modal-footer"><button class="btn btn-dark">Add user</button></div>
            </form>
        </div>
    </div>
    <div
        class="modal fade"
        id="taskModal"
        tabindex="-1">
        <div class="modal-dialog modal-lg">

            <form
                id="taskForm"
                class="modal-content">

                <div class="modal-header">

                    <h5
                        id="taskModalTitle"
                        class="modal-title">
                        Create Task
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">

                    <input
                        type="hidden"
                        id="taskId"
                        name="task_id">

                    <div class="mb-3">

                        <label class="form-label">
                            Project
                        </label>

                        <select
                            id="taskProject"
                            name="project_id"
                            class="form-select"
                            required>

                            <option value="">
                                Select project
                            </option>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Title
                        </label>

                        <input
                            type="text"
                            name="title"
                            class="form-control"
                            maxlength="200"
                            required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Description
                        </label>

                        <textarea
                            name="description"
                            class="form-control"
                            rows="4"></textarea>

                    </div>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label">
                                Assign To
                            </label>

                            <select
                                id="taskAssignee"
                                name="assigned_to"
                                class="form-select">

                                <option value="">
                                    Unassigned
                                </option>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                Priority
                            </label>

                            <select
                                name="priority"
                                class="form-select">

                                <option value="low">
                                    Low
                                </option>

                                <option value="medium" selected>
                                    Medium
                                </option>

                                <option value="high">
                                    High
                                </option>

                                <option value="urgent">
                                    Urgent
                                </option>

                            </select>

                        </div>

                    </div>

                    <div class="row g-3 mt-1">

                        <div class="col-md-6">

                            <label class="form-label">
                                Status
                            </label>

                            <select
                                name="status"
                                class="form-select">

                                <option value="todo">
                                    To Do
                                </option>

                                <option value="in_progress">
                                    In Progress
                                </option>

                                <option value="done">
                                    Done
                                </option>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                Due Date
                            </label>

                            <input
                                type="date"
                                name="due_date"
                                class="form-control">

                        </div>

                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-light"
                        data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="btn btn-dark">
                        Save Task
                    </button>

                </div>

            </form>

        </div>
    </div>
    <div
        class="modal fade"
        id="companyCreateModal"
        tabindex="-1">

        <div class="modal-dialog">

            <form
                id="companyCreateForm"
                class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">
                        Create Company
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">

                    <label class="form-label">
                        Company Name
                    </label>

                    <input
                        name="name"
                        class="form-control"
                        maxlength="160"
                        required>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-light"
                        data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button class="btn btn-dark">
                        Create Company
                    </button>

                </div>

            </form>

        </div>

    </div>
    <div class="toast-container position-fixed top-0 end-0 p-3">
        <div id="appToast" class="toast" role="alert">
            <div class="toast-header"><strong id="toastTitle" class="me-auto">Notice</strong><button type="button" class="btn-close" data-bs-dismiss="toast"></button></div>
            <div id="toastMessage" class="toast-body"></div>
        </div>
    </div>


    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(function() {
            const tokenKey = 'api_token',
                userKey = 'api_user';
            let token = localStorage.getItem(tokenKey),
                currentUser = JSON.parse(localStorage.getItem(userKey) || 'null');
            const permissions = {
                Owner: ['Manage companies', 'Manage users', 'Manage projects', 'Manage tasks', 'View reports'],
                Admin: ['Manage users', 'Manage projects', 'Manage tasks', 'View reports'],
                Manager: ['Manage projects', 'Create and assign tasks', 'View reports'],
                Employee: ['View assigned tasks', 'Update assigned tasks', 'Add comments']
            };

            function toast(message, title = 'Notice', type = 'danger') {
                $('#toastTitle').text(title).removeClass('text-danger text-success text-warning').addClass('text-' + type);
                $('#toastMessage').text(message);
                bootstrap.Toast.getOrCreateInstance('#appToast', {
                    delay: 5000
                }).show();
            }

            function clearSession() {
                localStorage.removeItem(tokenKey);
                localStorage.removeItem(userKey);
                token = null;
                currentUser = null;
                $('#appView, #sessionBar').addClass('d-none');
                $('#authView').removeClass('d-none');
            }

            function apiError(xhr) {
                if (xhr.status === 401) {
                    clearSession();
                    return 'Your session has expired. Please log in again.';
                }
                const response = xhr.responseJSON || {};
                if (response.errors) return Object.values(response.errors).flat().join(' ');
                return response.message || 'Something went wrong. Please try again.';
            }

            function settings() {
                return {
                    headers: {
                        Authorization: 'Bearer ' + token
                    },
                    dataType: 'json'
                };
            }

            function company() {

                return currentUser &&
                    currentUser.companies &&
                    currentUser.companies.length

                    ?
                    currentUser.companies[0]

                    :
                    null;
            }

            function can(action) {
                const role = company() ? company().role : '';
                return role === 'Owner' || (role === 'Admin' && ['users', 'project', 'task', 'report'].includes(action)) || (role === 'Manager' && ['project', 'task', 'report'].includes(action));
            }

            function escape(value) {
                return $('<div>').text(value || '').html();
            }

            function loadProjects() {
                $.ajax($.extend({
                    url: '/api/projects'
                }, settings())).done(function(response) {
                    $('#projectCount').text(response.total || 0);
                    $('#projects').html(response.data.length ? response.data.map(function(p) {
                        return '<tr><td class="fw-bold">' + escape(p.name) + '</td><td><span class="badge text-bg-success">' + escape(p.status) + '</span></td><td>' + p.tasks_count + '</td><td>' + new Date(p.created_at).toLocaleDateString() + '</td></tr>';
                    }).join('') : '<tr><td colspan="4" class="empty">No projects found.</td></tr>');
                }).fail(function(xhr) {
                    toast(apiError(xhr), 'Unable to load projects');
                });
            }

            let projectsCache = [];
            let usersCache = [];
            let taskCache = {};

            function loadProjectsForTaskForm() {

                $.ajax($.extend({
                        url: '/api/projects'
                    }, settings()))
                    .done(function(response) {

                        projectsCache = response.data || [];

                        $('#taskProject').html(
                            '<option value="">Select project</option>' +
                            projectsCache.map(function(p) {

                                return `
                    <option value="${p.id}">
                        ${escape(p.name)}
                    </option>
                `;

                            }).join('')
                        );

                    })
                    .fail(function(xhr) {

                        toast(
                            apiError(xhr),
                            'Unable to load projects'
                        );

                    });
            }

            function loadUsers() {
                if (!can('users')) return;
                $.ajax($.extend({
                    url: '/api/users'
                }, settings())).done(function(response) {
                    $('#users').html(response.data.length ? response.data.map(function(u) {
                        return '<tr><td class="fw-bold">' + escape(u.name) + '</td><td>' + escape(u.email) + '</td><td><span class="badge text-bg-info">' + escape(u.role) + '</span></td><td><button class="btn btn-sm btn-outline-danger remove-user" data-id="' + u.id + '">Remove</button></td></tr>';
                    }).join('') : '<tr><td colspan="4" class="empty">No users found.</td></tr>');
                }).fail(function(xhr) {
                    toast(apiError(xhr), 'Unable to load people');
                });
            }

            function loadReports() {
                $.ajax($.extend({
                    url: '/api/projects'
                }, settings())).done(function(projects) {
                    const total = projects.data.reduce((sum, p) => sum + (p.tasks_count || 0), 0);
                    $('#completionText').text(total ? 'Task totals are available from the Tasks view.' : 'No task data yet.');
                    $('#completionBar').css('width', total ? '25%' : '0%');
                });
            }

            function showSession() {

    if (!token || !currentUser) {
        return clearSession();
    }

    const c = company();

    const role = c
        ? c.role
        : '';

    $('#identity').text(
        currentUser.name +
        ' | ' +
        (
            c
                ? c.name + ' - ' + role
                : 'No company'
        )
    );

    $('#companyName').text(
        c ? c.name : 'No company'
    );

    $('#currentCompanyName').text(
        c ? c.name : 'No company'
    );

    $('#companyEditName').val(
        c ? c.name : ''
    );

    $('#companyRole, #roleDisplay').text(
        role || 'No role'
    );

    $('#permissionList').html(
        (permissions[role] || [])
            .map(function (permission) {
                return '<li>' +
                    escape(permission) +
                    '</li>';
            })
            .join('')
    );

    $('#peopleMenu')
        .toggleClass(
            'd-none',
            !can('users')
        );

    $('#reportsMenu')
        .toggleClass(
            'd-none',
            !can('report')
        );

    $('#companyMenu')
        .toggleClass(
            'd-none',
            role !== 'Owner'
        );

    $('#newProjectButton')
        .toggleClass(
            'd-none',
            !can('project')
        );

    $('#newTaskButton')
        .toggleClass(
            'd-none',
            !can('task')
        );

    $('#newCompanyButton')
        .toggleClass(
            'd-none',
            role !== 'Owner'
        );

    $('#authView').addClass('d-none');

    $('#appView').removeClass('d-none');

    $('#sessionBar')
        .removeClass('d-none')
        .addClass('d-flex');

    loadProjects();
    loadTasks();
    loadReports();

    if (can('users')) {
        loadUsers();
    }
}

            function loadTaskAssignees() {

                $.ajax($.extend({
                        url: '/api/users'
                    }, settings()))
                    .done(function(response) {

                        usersCache = response.data || [];

                        $('#taskAssignee').html(
                            '<option value="">Unassigned</option>' +
                            usersCache.map(function(user) {

                                return `
                    <option value="${user.id}">
                        ${escape(user.name)} (${escape(user.role)})
                    </option>
                `;

                            }).join('')
                        );

                    })
                    .fail(function(xhr) {

                        // Employee doesn't have permission to call /api/users.
                        $('#taskAssignee').html(
                            '<option value="">Unassigned</option>'
                        );

                    });
            }

            function loadTasks() {

                const data = {
                    per_page: 20
                };

                if ($('#taskStatus').val()) {
                    data.status = $('#taskStatus').val();
                }

                if ($('#taskPriority').val()) {
                    data.priority = $('#taskPriority').val();
                }

                if ($('#taskSearch').val()) {
                    data.search = $('#taskSearch').val();
                }

                $.ajax($.extend({
                        url: '/api/tasks',
                        data: data
                    }, settings()))

                    .done(function(response) {

                        $('#taskCount').text(
                            response.total || 0
                        );

                        taskCache = {};

                        if (!response.data || !response.data.length) {

                            $('#tasks').html(`
                <tr>
                    <td
                        colspan="7"
                        class="empty"
                    >
                        No tasks found.
                    </td>
                </tr>
            `);

                            return;
                        }

                        $('#tasks').html(

                            response.data.map(function(task) {

                                taskCache[task.id] = task;

                                const canEdit =
                                    can('task') ||
                                    (
                                        task.assigned_to &&
                                        Number(task.assigned_to) ===
                                        Number(currentUser.id)
                                    );

                                const canDelete = can('task');

                                return `
                    <tr>

                        <td>
                            <div class="fw-bold">
                                ${escape(task.title)}
                            </div>

                            ${
                                task.description
                                    ? `<small class="text-muted">
                                        ${escape(
                                            task.description.substring(0, 80)
                                        )}
                                       </small>`
                                    : ''
                            }
                        </td>

                        <td>
                            ${escape(
                                task.project?.name || '-'
                            )}
                        </td>

                        <td>
                            ${escape(
                                task.assignee?.name || 'Unassigned'
                            )}
                        </td>

                        <td>
                            <span class="badge text-bg-warning">
                                ${escape(task.priority || 'medium')}
                            </span>
                        </td>

                        <td>
                            <span class="badge text-bg-secondary">
                                ${escape(task.status)}
                            </span>
                        </td>

                        <td>
                            ${task.due_date
                                ? new Date(
                                    task.due_date
                                  ).toLocaleDateString()
                                : '-'}
                        </td>

                        <td>

                            ${
                                canEdit
                                ? `
                                    <button
                                        class="btn btn-sm btn-outline-primary edit-task"
                                        data-id="${task.id}"
                                    >
                                        Edit
                                    </button>
                                `
                                : ''
                            }

                            ${
                                canDelete
                                ? `
                                    <button
                                        class="btn btn-sm btn-outline-danger delete-task"
                                        data-id="${task.id}"
                                    >
                                        Delete
                                    </button>
                                `
                                : ''
                            }

                        </td>

                    </tr>
                `;

                            }).join('')

                        );

                    })

                    .fail(function(xhr) {

                        toast(
                            apiError(xhr),
                            'Unable to load tasks'
                        );

                    });
            }

            $('#newTaskButton').on('click', function() {

                $('#taskModalTitle').text(
                    'Create Task'
                );

                $('#taskForm')[0].reset();

                $('#taskId').val('');

                loadProjectsForTaskForm();
                loadTaskAssignees();

            });

            $(document).on(
                'click',
                '.edit-task',
                function() {

                    const id = $(this).data('id');

                    const task = taskCache[id];

                    if (!task) {
                        toast(
                            'Task data not found.',
                            'Error'
                        );
                        return;
                    }

                    $('#taskModalTitle').text(
                        'Edit Task'
                    );

                    $('#taskId').val(task.id);

                    const form = $('#taskForm')[0];

                    form.title.value =
                        task.title || '';

                    form.description.value =
                        task.description || '';

                    form.priority.value =
                        task.priority || 'medium';

                    form.status.value =
                        task.status || 'todo';

                    form.due_date.value =
                        task.due_date ?
                        task.due_date.substring(0, 10) :
                        '';

                    loadProjectsForTaskForm();
                    loadTaskAssignees();

                    setTimeout(function() {

                        $('#taskProject').val(
                            task.project_id
                        );

                        $('#taskAssignee').val(
                            task.assigned_to || ''
                        );

                    }, 300);

                    bootstrap.Modal
                        .getOrCreateInstance(
                            document.getElementById('taskModal')
                        )
                        .show();
                }
            );

            $(document).on(
                'click',
                '.delete-task',
                function() {

                    const id = $(this).data('id');

                    if (
                        !window.confirm(
                            'Are you sure you want to delete this task?'
                        )
                    ) {
                        return;
                    }

                    $.ajax($.extend({

                            url: '/api/tasks/' + id,

                            method: 'DELETE'

                        }, settings()))

                        .done(function() {

                            toast(
                                'Task deleted successfully.',
                                'Success',
                                'success'
                            );

                            loadTasks();

                        })

                        .fail(function(xhr) {

                            toast(
                                apiError(xhr),
                                'Unable to delete task'
                            );

                        });

                }
            );

            $('#taskForm').on('submit', function(e) {

                e.preventDefault();

                const form = this;

                const taskId = $('#taskId').val();

                const data = Object.fromEntries(
                    new FormData(form)
                );

                delete data.task_id;

                // CREATE
                if (!taskId) {

                    const projectId = data.project_id;

                    delete data.project_id;

                    $.ajax($.extend({
                            url: '/api/projects/' + projectId + '/tasks',
                            method: 'POST',
                            data: data
                        }, settings()))

                        .done(function() {

                            bootstrap.Modal
                                .getInstance(
                                    document.getElementById('taskModal')
                                )
                                .hide();

                            form.reset();

                            toast(
                                'Task created successfully.',
                                'Success',
                                'success'
                            );

                            loadTasks();

                        })

                        .fail(function(xhr) {

                            toast(
                                apiError(xhr),
                                'Unable to create task'
                            );

                        });

                    return;
                }

                // UPDATE
                $.ajax($.extend({

                        url: '/api/tasks/' + taskId,

                        method: 'PUT',

                        data: data

                    }, settings()))

                    .done(function() {

                        bootstrap.Modal
                            .getInstance(
                                document.getElementById('taskModal')
                            )
                            .hide();

                        form.reset();

                        $('#taskId').val('');

                        toast(
                            'Task updated successfully.',
                            'Success',
                            'success'
                        );

                        loadTasks();

                    })

                    .fail(function(xhr) {

                        toast(
                            apiError(xhr),
                            'Unable to update task'
                        );

                    });

            });

            function switchView(view) {
                $('.view').removeClass('active');
                $('#' + view + 'View').addClass('active');
                $('.nav-link').removeClass('active');
                $('[data-view="' + view + '"]').addClass('active');
                $('#sidebar').removeClass('open');
                if (view === 'projects') loadProjects();
                if (view === 'tasks') loadTasks();
                if (view === 'people') loadUsers();
            }
            $(document).on('click', '[data-view]', function(e) {
                e.preventDefault();
                const view = $(this).data('view');
                switchView(view);
                if (view === 'company') $('#companyEditName').val(company() ? company().name : '');
            });
            $('#menuToggle').on('click', () => $('#sidebar').toggleClass('open'));
            $('#taskStatus, #taskPriority').on('change', loadTasks);
            $('#taskSearch').on('input', loadTasks);
            $('#loginForm').on('submit', function(e) {
                e.preventDefault();
                const form = this;
                $.ajax({
                    url: '/api/login',
                    method: 'POST',
                    data: {
                        email: form.email.value,
                        password: form.password.value
                    },
                    dataType: 'json'
                }).done(function(r) {
                    token = r.token;
                    currentUser = r.user;
                    localStorage.setItem(tokenKey, token);
                    localStorage.setItem(userKey, JSON.stringify(currentUser));
                    toast('Signed in successfully.', 'Welcome', 'success');
                    showSession();
                }).fail(function(xhr) {
                    toast(apiError(xhr), 'Login failed');
                });
            });
            $('#logoutButton').on('click', function() {
                $.ajax($.extend({
                    url: '/api/logout',
                    method: 'POST'
                }, settings())).always(function() {
                    clearSession();
                    toast('You have been logged out.', 'Signed out', 'success');
                });
            });
            $('#projectForm').on('submit', function(e) {
                e.preventDefault();
                $.ajax($.extend({
                    url: '/api/projects',
                    method: 'POST',
                    data: Object.fromEntries(new FormData(this))
                }, settings())).done(function() {
                    bootstrap.Modal.getInstance(document.getElementById('projectModal')).hide();
                    $('#projectForm')[0].reset();
                    toast('Project created.', 'Success', 'success');
                    loadProjects();
                }).fail(function(xhr) {
                    toast(apiError(xhr), 'Unable to create project');
                });
            });
            $('#userForm').on('submit', function(e) {
                e.preventDefault();
                $.ajax($.extend({
                    url: '/api/users',
                    method: 'POST',
                    data: Object.fromEntries(new FormData(this))
                }, settings())).done(function() {
                    bootstrap.Modal.getInstance(document.getElementById('userModal')).hide();
                    $('#userForm')[0].reset();
                    toast('User added to your company.', 'Success', 'success');
                    loadUsers();
                }).fail(function(xhr) {
                    toast(apiError(xhr), 'Unable to add user');
                });
            });

            $('#companyCreateForm').on(
                'submit',
                function(e) {

                    e.preventDefault();

                    const form = this;

                    $.ajax($.extend({

                            url: '/api/companies',

                            method: 'POST',

                            data: Object.fromEntries(
                                new FormData(form)
                            )

                        }, settings()))

                        .done(function(response) {

                            const newCompany =
                                response.company;

                            /*
                             * Add newly created company
                             * to current user's companies.
                             */
                            currentUser.companies.push(
                                newCompany
                            );

                            /*
                             * Make new company the
                             * current company in this
                             * simple implementation.
                             */
                            currentUser.companies = [
                                newCompany,
                                ...currentUser.companies.filter(
                                    c => c.id !== newCompany.id
                                )
                            ];

                            localStorage.setItem(
                                userKey,
                                JSON.stringify(currentUser)
                            );

                            bootstrap.Modal
                                .getInstance(
                                    document.getElementById(
                                        'companyCreateModal'
                                    )
                                )
                                .hide();

                            form.reset();

                            showSession();

                            toast(
                                'Company created successfully.',
                                'Success',
                                'success'
                            );

                        })

                        .fail(function(xhr) {

                            toast(
                                apiError(xhr),
                                'Unable to create company'
                            );

                        });

                }
            );
            $('#companyForm').on('submit', function(e) {
                e.preventDefault();
                $.ajax($.extend({
                    url: '/api/company',
                    method: 'PUT',
                    data: Object.fromEntries(new FormData(this))
                }, settings())).done(function(updated) {
                    if (currentUser.companies[0]) currentUser.companies[0].name = updated.name;
                    localStorage.setItem(userKey, JSON.stringify(currentUser));
                    $('#companyName').text(updated.name);
                    $('#identity').text(currentUser.name + ' | ' + updated.name + ' - ' + company().role);
                    toast('Company settings updated.', 'Success', 'success');
                }).fail(function(xhr) {
                    toast(apiError(xhr), 'Unable to update company');
                });
            });
            $(document).on('click', '.remove-user', function() {
                const id = $(this).data('id');
                if (!window.confirm('Remove this user from the company?')) return;
                $.ajax($.extend({
                    url: '/api/users/' + id,
                    method: 'DELETE'
                }, settings())).done(function() {
                    toast('User removed from the company.', 'Success', 'success');
                    loadUsers();
                }).fail(function(xhr) {
                    toast(apiError(xhr), 'Unable to remove user');
                });
            });
            showSession();
        });
    </script>
</body>

</html>