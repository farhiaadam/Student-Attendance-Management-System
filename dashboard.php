<?php
// Dashboard: only logged-in users with a live session may open this page
require __DIR__ . '/config/config.php';
header('Content-Type: text/html; charset=UTF-8');   // config.php sends JSON by default

$message = '';
if (!isset($_SESSION['user_id'])) {
    $message = 'Please login';
} elseif (time() - $_SESSION['last_activity'] > $timeout) {
    $message = 'Session expired';
}
if ($message !== '') {
    session_unset();
    session_destroy();
    header('Location: login.html?msg=' . urlencode($message));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>
  <script>
    // A new tab goes to login
    if (!sessionStorage.getItem('loggedTab')) location.replace('login.html');
  </script>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body data-page="dashboard">
  <div class="layout">
    <aside>
      <h1>Attendance</h1>
      <nav id="tabs"></nav>
    </aside>
    <main>
      <div class="top">
        <h2 id="title">Dashboard</h2>
        <div class="user"><img id="photo" alt="" hidden><b id="initial"></b> <span id="who"></span> <button id="logout">Logout</button></div>
      </div>
      <p id="msg"></p>
      <section id="cards"></section>
      <section id="view" hidden></section>
      <section id="crud" hidden>
        <form id="editor" hidden></form>
        <input id="search" placeholder="Search...">
        <div class="scroll"><table id="table"></table></div>
      </section>
    </main>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script>
    let current = '';   // open table
    let info = {};      // table data
    let me = {};        // logged-in user
    const colors = ['#1d4ed8', '#38bdf8', '#0f9d76', '#e08a0b'];

    function message(text, ok) { $('#msg').text(text).toggleClass('ok', !!ok); }
    function safe(text) { return $('<div>').text(text ?? '').html().replace(/"/g, '&quot;'); }
    function nice(name) { return name.replace('_id', '').replace(/_/g, ' '); }
    function avatar(file, name) {
      return file ? '<img class="avatar" src="uploads/' + safe(file) + '" alt="">'
                  : '<b class="avatar">' + safe((name || '?').charAt(0).toUpperCase()) + '</b>';
    }

    // One AJAX helper
    function api(file, data, done) {
      const options = { url: 'api/' + file, method: 'POST', data: data, dataType: 'json' };
      if (data instanceof FormData) { options.processData = false; options.contentType = false; }  // picture upload
      $.ajax(options).done(function (res) {
        if (res.status) done(res); else message(res.message);
      }).fail(function (xhr) {
        const text = xhr.responseJSON ? xhr.responseJSON.message : 'Server error';
        if (xhr.status === 401) location.href = 'login.html?msg=' + encodeURIComponent(text);
        else message(text);
      });
    }

    // Home cards
    function home() {
      current = '';
      $('#title').text('Dashboard');
      $('#crud, #view').prop('hidden', true);
      if (me.user_type !== 'admin') {
        $('#cards').html('<div class="card" style="--c:' + colors[0] + '"><b>👋</b><span>Welcome, ' + safe(me.first_name) + '</span></div>').prop('hidden', false);
        return;
      }
      api('stats.php', {}, function (res) {
        let html = '';
        Object.entries(res.data).forEach(function ([name, count], i) {
          html += '<div class="card" style="--c:' + colors[i % 4] + '"><b>' + count + '</b><span>' + safe(name) + '</span></div>';
        });
        $('#cards').html(html).prop('hidden', false);
      });
    }

    // SELECT: read the rows
    function load(table) {
      current = table;
      api(table + '.php', { action: 'list' }, function (res) {
        info = res.data;
        $('#title').text(nice(table));
        $('#cards, #view').prop('hidden', true);
        $('#crud').prop('hidden', false);
        $('#search').val('');
        $('#table').toggleClass('wrap-text', current === 'pages');
        if (current === 'pages') {
          info.rows.sort((a, b) => a.id - b.id);
          drawPages();
          drawForm({});
          return;
        }
        const names = Object.keys(info.fields).filter(n => n !== 'password');

        let html = '<tr><th>ID</th>';
        names.forEach(n => html += '<th>' + nice(n) + '</th>');
        if (info.canEdit) html += '<th>Actions</th>';
        html += '</tr>';

        info.rows.forEach(function (row, i) {
          html += '<tr><td>' + row.id + '</td>';
          names.forEach(function (n) {
            const found = info.options[n] && info.options[n].find(o => o.id == row[n]);
            html += '<td>' + (info.fields[n] === 'file' ? avatar(row[n], row.first_name) : safe(found ? found.label : row[n])) + '</td>';
          });
          if (info.canEdit) {
            html += '<td><button class="edit" data-i="' + i + '">Edit</button> ' +
                    '<button class="red delete" data-id="' + row.id + '">Delete</button></td>';
          }
          html += '</tr>';
        });
        $('#table').html(html);
        drawForm({});
      });
    }

    // Pages screen: [name, title hint, content hint]
    // Listed in the same order as they appear on the website
    const places = {
      logo:    ['Navbar - left: website name', 'Name, e.g. UniAttend', 'One sentence, shown bottom left in the footer'],
      nav:     ['Navbar - middle: menu link', 'Link name, e.g. About Us', 'File it opens, e.g. about.php'],
      badge:   ['Home - small label above main title', 'Short text, e.g. Ocean University', 'Type: Badge'],
      header:  ['Home - big main title', 'Main title', 'Short description under the title'],
      heading: ['Home - Features heading', 'Heading', 'Short description'],
      card:    ['Home - feature box', 'Box title', 'Box text'],
      sidebar: ['Home - lower left menu', 'Link name', 'Text shown on the right when clicked'],
      footer:  ['Footer - very bottom line', 'Type: Footer', 'Text at the very bottom'],
      about_head:   ['About page - top title', 'Title', 'Short description'],
      about:   ['About page - section', 'Title', 'Text'],
      contact_head: ['Contact page - top title', 'Title', 'Short description'],
      info:    ['Contact page - contact detail', 'Phone, Email ...', 'Number or email address'],
      social:  ['Contact page - social media link', 'Facebook, TikTok ...', 'Link (https://...)']
    };
    const groups = [
      ['Navbar (top of website). Login and Register on the right are fixed', ['logo', 'nav']],
      ['Home page', ['badge', 'header', 'heading', 'card', 'sidebar']],
      ['Footer (bottom of website)', ['footer']],
      ['About page', ['about_head', 'about']],
      ['Contact page', ['contact_head', 'info', 'social']]
    ];
    function drawPages() {
      let html = '<tr><th>Where it shows</th><th>Title</th><th>Content</th><th>Actions</th></tr>';
      groups.forEach(function ([title, list]) {
        html += '<tr class="group"><th colspan="4">' + title + '</th></tr>';
        list.forEach(function (place) {
          info.rows.forEach(function (row, i) {
            if (row.place !== place) return;
            html += '<tr><td>' + places[place][0] + '</td><td>' + safe(row.title) + '</td><td>' + safe(row.content) + '</td>' +
              '<td class="actions"><button class="edit" data-i="' + i + '">Edit</button> ' +
              '<button class="red delete" data-id="' + row.id + '">Delete</button></td></tr>';
          });
        });
      });
      $('#table').html(html);
    }
    function hints() {
      const h = places[$('#editor [name=place]').val()] || ['', 'Choose a place first', 'Choose a place first'];
      $('#editor [name=title]').attr('placeholder', h[1]);
      $('#editor [name=content]').attr('placeholder', h[2]);
    }

    // Build the insert/update form
    function drawForm(row) {
      if (!info.canEdit) { $('#editor').prop('hidden', true); return; }
      let html = '<input type="hidden" name="id" value="' + (row.id || '') + '">';

      $.each(info.fields, function (name, type) {
        let input;
        if (type === 'file') {
          input = '<input type="file" name="' + name + '" accept="image/png,image/jpeg">';
        } else if (Array.isArray(type) || type[0] === '@') {
          const list = Array.isArray(type) ? type.map(v => ({ id: v, label: current === 'pages' && places[v] ? places[v][0] : v })) : info.options[name];
          input = '<select name="' + name + '" required><option value="">Choose</option>';
          list.forEach(o => input += '<option value="' + safe(o.id) + '"' +
            (o.id == row[name] ? ' selected' : '') + '>' + safe(o.label) + '</option>');
          input += '</select>';
        } else {
          const extra = type === 'password' && row.id ? 'placeholder="Leave empty to keep"' : 'required';
          const auto = type === 'password' ? 'new-password' : 'off';
          input = '<input type="' + type + '" name="' + name + '" value="' + safe(row[name]) + '" autocomplete="' + auto + '" ' + extra + '>';
        }
        html += '<label>' + nice(name) + input + '</label>';
      });

      html += '<button>' + (row.id ? 'Update' : 'Insert') + '</button>' +
              '<button type="button" class="gray" id="cancel">Clear</button>';
      $('#editor').html(html).prop('hidden', false);
      if (current === 'pages') hints();
    }

    $('#editor').on('change', '[name=place]', hints);

    // INSERT / UPDATE
    $('#editor').on('submit', function (e) {
      e.preventDefault();
      const data = new FormData(this);
      data.append('action', 'save');
      api(current + '.php', data, function (res) {
        message(res.message, true);
        showUser();
        load(current);
      });
    }).on('click', '#cancel', () => drawForm({}));

    // EDIT and DELETE
    $('#table').on('click', '.edit', function () {
      drawForm(info.rows[$(this).data('i')]);
      $('#editor')[0].scrollIntoView();
    }).on('click', '.delete', function () {
      if (!confirm('Delete this record?')) return;
      api(current + '.php', { action: 'delete', id: $(this).data('id') }, function (res) {
        message(res.message, true);
        load(current);
      });
    });

    // Search
    $('#search').on('input', function () {
      const word = this.value.toLowerCase();
      $('#table tr:gt(0)').not('.group').each(function () {
        $(this).toggle($(this).text().toLowerCase().includes(word));
      });
      // Hide section titles that have no matching rows
      $('#table tr.group').each(function () {
        $(this).toggle(!word || $(this).nextUntil('.group').filter(function () { return this.style.display !== 'none'; }).length > 0);
      });
    });

    // Logout
    $('#logout').on('click', function () {
      api('auth.php', { action: 'logout' }, () => location.href = 'login.html');
    });

    // Sidebar button
    function tab(name, open) {
      return $('<button>').text(name).on('click', function () {
        $('#tabs button').removeClass('active');
        $(this).addClass('active');
        message('');
        open();
      }).appendTo('#tabs');
    }

    // ===== Teacher and student views =====
    function show(title, html) {
      $('#title').text(title);
      $('#cards, #crud').prop('hidden', true);
      $('#view').html(html).prop('hidden', false);
    }
    function table(heads, rows) {
      if (!rows.length) return '<div class="panel">No records yet.</div>';
      return '<div class="scroll"><table><tr>' + heads.map(h => '<th>' + h + '</th>').join('') + '</tr>' +
        rows.map(r => '<tr>' + r.map(c => '<td>' + safe(c) + '</td>').join('') + '</tr>').join('') + '</table></div>';
    }
    function box(cls, id, title, lines) {
      return '<button class="box ' + cls + '" data-id="' + Number(id) + '"><b>' + safe(title) + '</b>' + lines.map(safe).join('<br>') + '</button>';
    }

    // ===== Admin: edit the About and Contact pages =====
    // [place, section name, can add or delete]
    const editable = {
      about_page:   [['about_head', 'Top heading', false], ['about', 'About sections', true]],
      contact_page: [['contact_head', 'Top heading', false], ['info', 'Contact details (phone, email)', true], ['social', 'Social media', true]]
    };
    function itemForm(row, place, canRemove) {
      return '<form class="panel item"><input type="hidden" name="id" value="' + (row.id || '') + '">' +
        '<input type="hidden" name="place" value="' + place + '">' +
        '<label>Title<input name="title" maxlength="100" required value="' + safe(row.title) + '"></label>' +
        '<label>Text<textarea name="content" rows="3" maxlength="500" required>' + safe(row.content) + '</textarea></label>' +
        '<button>' + (row.id ? 'Save' : 'Add') + '</button> ' +
        (row.id && canRemove ? '<button type="button" class="red remove">Delete</button>' : '') + '</form>';
    }
    function editPage(name, file) {
      current = name;
      api('pages.php', { action: 'list' }, function (res) {
        if (current !== name) return;
        let html = '<p class="sub"><a href="' + file + '" target="_blank">View page</a></p>';
        editable[name].forEach(function ([place, title, many]) {
          const list = res.data.rows.filter(r => r.place === place).sort((a, b) => a.id - b.id);
          html += '<h3>' + title + '</h3>';
          list.forEach(r => html += itemForm(r, place, many));
          if (many) html += '<h4>Add a new one</h4>';
          if (many || !list.length) html += itemForm({}, place, many);
        });
        show(nice(name), html);
      });
    }
    const reopen = () => editPage(current, current === 'about_page' ? 'about.php' : 'contact.php');

    const views = {
      about_page: () => editPage('about_page', 'about.php'),
      contact_page: () => editPage('contact_page', 'contact.php'),
      my_courses: function () {
        api('portal.php', { action: 'courses' }, function (res) {
          const d = res.data, year = d.semester ? Math.ceil(d.semester / 2) : '-';
          let html = '<p class="sub">Year ' + year + ' · Semester ' + safe(d.semester || '-') + ' · ' + safe(d.department || '-') + '</p><div class="grid">';
          d.courses.forEach(c => html += box('course', c.id, c.course, ['Semester ' + c.semester, c.enrolled > 0 ? 'Enrolled' : 'Not enrolled']));
          show('my courses', html + '</div>' + (d.courses.length ? '' : '<div class="panel">No courses yet.</div>'));
        });
      },
      course: function (id) {
        api('portal.php', { action: 'course', id: id }, function (res) {
          const d = res.data;
          let html = '<p class="sub">' + safe(d.course.faculty) + ' · ' + safe(d.course.department) + ' · Semester ' + safe(d.course.semester) + '</p>';
          d.classes.forEach(c => html += '<div class="panel person">' + avatar(c.picture, c.lecturer) + '<div><b>' + safe(c.name) +
            (c.mine > 0 ? ' ✅ Your class' : '') + '</b><br>' + safe(c.lecturer) + '<br>' + safe(c.phone) + ' · ' + safe(c.email) + '</div></div>');
          if (!d.classes.length) html += '<div class="panel">No class yet.</div>';
          html += '<h3>My Attendance</h3>' + table(['Date', 'Topic', 'Status'], d.records.map(r => [r.session_date, r.topic, r.status]));
          show(d.course.course, html);
        });
      },
      my_attendance: function () {
        api('portal.php', { action: 'attendance' }, function (res) {
          const list = res.data;
          const n = s => list.filter(r => r.status === s).length;
          const rate = list.length ? Math.round((list.length - n('Absent')) / list.length * 100) + '%' : '-';
          const cards = [['Total', list.length], ['Present', n('Present')], ['Absent', n('Absent')], ['Late', n('Late')], ['Rate', rate]];
          show('my attendance', '<div class="stats">' + cards.map((c, i) => '<div class="card" style="--c:' + colors[i % 4] + '"><b>' + c[1] + '</b><span>' + c[0] + '</span></div>').join('') +
            '</div>' + table(['Date', 'Course', 'Topic', 'Status'], list.map(r => [r.session_date, r.course, r.topic, r.status])));
        });
      },
      teachers: function () {
        api('portal.php', { action: 'teachers' }, function (res) {
          show('teachers', res.data.map(t => '<div class="panel person">' + avatar(t.picture, t.name) + '<div><b>' + safe(t.name) + '</b><br>' + safe(t.phone) + '</div></div>').join('') || '<div class="panel">No teachers yet.</div>');
        });
      },
      profile: function () {
        api('portal.php', { action: 'profile' }, function (res) {
          show('profile', '<div class="panel">' + avatar(me.picture, me.first_name) +
            Object.entries(res.data).map(([k, v]) => '<p><b>' + safe(nice(k)) + ':</b> ' + safe(v ?? '-') + '</p>').join('') + '</div>');
        });
      },
      my_classes: function () {
        api('portal.php', { action: 'classes' }, function (res) {
          let html = '<div class="grid">';
          res.data.forEach(c => html += box('class', c.id, c.course, [c.name + ' · Semester ' + c.semester, c.total + ' students']));
          show('my classes', html + '</div>' + (res.data.length ? '' : '<div class="panel">No classes yet. Ask the admin.</div>'));
        });
      },
      take: function (id) {
        api('portal.php', { action: 'students', class: id }, function (res) {
          const d = res.data;
          let html = '<form id="take" class="panel"><input type="hidden" name="class" value="' + Number(id) + '">' +
            '<input name="topic" placeholder="Lesson topic" maxlength="100"><table><tr><th>Picture</th><th>Student</th><th>Present</th></tr>';
          d.students.forEach(s => html += '<tr><td>' + avatar(s.picture, s.name) + '</td><td>' + safe(s.name) + '</td><td><input type="checkbox" name="present[]" value="' +
            Number(s.id) + '"' + (s.status === 'Present' ? ' checked' : '') + '></td></tr>');
          html += '</table>' + (d.students.length ? '<button>Save Attendance</button>' : 'No students in this class.') + '</form>';
          show(d.class.course + ' · ' + d.class.name, html);
        });
      }
    };

    $('#view').on('submit', '.item', function (e) {
      e.preventDefault();
      api('pages.php', $(this).serialize() + '&action=save', function (res) { message(res.message, true); reopen(); });
    }).on('click', '.remove', function () {
      if (!confirm('Delete this record?')) return;
      api('pages.php', { action: 'delete', id: $(this).closest('form').find('[name=id]').val() },
        function (res) { message(res.message, true); reopen(); });
    });

    $('#view').on('click', '.course', function () { views.course($(this).data('id')); })
      .on('click', '.class', function () { views.take($(this).data('id')); })
      .on('submit', '#take', function (e) {
        e.preventDefault();
        api('portal.php', $(this).serialize() + '&action=take', res => message(res.message, true));
      });

    // Picture and name in the corner
    function showUser(done) {
      api('auth.php', { action: 'me' }, function (res) {
        me = res.data;
        $('#who').text(me.first_name + ' (' + me.user_type + ')');
        $('#photo').prop('hidden', !me.picture);
        $('#initial').prop('hidden', !!me.picture).text(me.first_name.charAt(0).toUpperCase());
        if (me.picture) $('#photo').attr('src', 'uploads/' + me.picture);
        if (done) done();
      });
    }

    // Start: the menu depends on the role
    showUser(function () {
      api('menu.php', {}, function (menu) {
        const first = tab('Dashboard', home);
        menu.data.forEach(t => tab(nice(t), () => views[t] ? views[t]() : load(t)));
        $('<a href="index.html">').text('Home').appendTo('#tabs');
        first.click();
      });
    });

    // Check session expiry
    setInterval(() => api('auth.php', { action: 'me' }, () => {}), 20000);
  </script>
</body>
</html>