/* =====================================================================
   UriosPay - administrator security centre
   Refreshes read-only data every 60 seconds. Every value from the server
   is inserted with textContent, never innerHTML, so log data cannot run
   script in the administrator's browser.
   ===================================================================== */
(function () {
  'use strict';

  var root = document.querySelector('[data-admin-root]');
  if (!root) {
    return;
  }

  var endpoint = root.getAttribute('data-endpoint');
  var canvas = document.getElementById('failedChart');
  var chart = null;

  function number(value) {
    return String(value);
  }

  function setStat(key, value) {
    var element = document.querySelector('[data-stat="' + key + '"]');
    if (element) {
      element.textContent = number(value);
    }
  }

  function buildChart(labels, values) {
    if (!canvas || typeof window.Chart === 'undefined') {
      return;
    }
    if (chart) {
      chart.data.labels = labels;
      chart.data.datasets[0].data = values;
      chart.update();
      return;
    }
    chart = new window.Chart(canvas.getContext('2d'), {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          label: 'Failed log-ins',
          data: values,
          backgroundColor: 'rgba(178, 58, 58, 0.72)',
          borderColor: '#b23a3a',
          borderWidth: 1,
          borderRadius: 4,
          maxBarThickness: 26
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: { backgroundColor: '#0b1f3f', padding: 10, displayColors: false }
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: '#5d6b82', font: { size: 10 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 12 }
          },
          y: {
            beginAtZero: true,
            ticks: { color: '#5d6b82', precision: 0, font: { size: 10 } },
            grid: { color: '#e7edf6' }
          }
        }
      }
    });
  }

  if (canvas) {
    try {
      var labels = JSON.parse(canvas.getAttribute('data-labels') || '[]');
      var values = JSON.parse(canvas.getAttribute('data-values') || '[]');
      buildChart(labels, values);
    } catch (error) {
      // The table still works without the chart.
    }
  }

  function renderTopIps(rows) {
    var target = document.querySelector('[data-top-ips]');
    if (!target) {
      return;
    }
    target.textContent = '';
    if (!rows.length) {
      var empty = document.createElement('p');
      empty.className = 'muted small mb-0';
      empty.textContent = 'No failed attempts recorded in the last 24 hours.';
      target.appendChild(empty);
      return;
    }
    rows.forEach(function (row) {
      var item = document.createElement('div');
      item.className = 'ip-row';

      var ip = document.createElement('span');
      ip.className = 'ip-row__ip';
      ip.textContent = row.ip_address;

      var count = document.createElement('span');
      count.className = 'ip-row__count';
      count.textContent = number(row.failures);

      var status = document.createElement('span');
      status.className = 'status ' + (row.blocked ? 'status--failed' : 'status--pending');
      status.textContent = row.blocked ? 'Blocked' : 'Watching';

      item.appendChild(ip);
      item.appendChild(count);
      item.appendChild(status);
      target.appendChild(item);
    });
  }

  function renderActiveBlocks(rows) {
    var target = document.querySelector('[data-active-blocks]');
    if (!target) {
      return;
    }
    target.textContent = '';
    if (!rows.length) {
      var empty = document.createElement('p');
      empty.className = 'muted small mb-0';
      empty.textContent = 'No IP address is blocked right now.';
      target.appendChild(empty);
      return;
    }
    rows.forEach(function (block) {
      var item = document.createElement('div');
      item.className = 'ip-row';

      var ip = document.createElement('span');
      ip.className = 'ip-row__ip';
      ip.textContent = block.ip_address;

      var count = document.createElement('span');
      count.className = 'tiny muted';
      count.textContent = number(block.failure_count) + ' failures';

      var status = document.createElement('span');
      status.className = 'status status--failed';
      status.textContent = 'Until ' + block.blocked_until;

      item.appendChild(ip);
      item.appendChild(count);
      item.appendChild(status);
      target.appendChild(item);
    });
  }

  function renderFlags(rows) {    var target = document.querySelector('[data-flags]');
    if (!target) {
      return;
    }
    target.textContent = '';
    if (!rows.length) {
      var empty = document.createElement('p');
      empty.className = 'muted small mb-0';
      empty.textContent = 'No flags yet. Run the monitoring script to scan the log.';
      target.appendChild(empty);
      return;
    }
    rows.forEach(function (flag) {
      var item = document.createElement('div');
      item.className = 'flag';

      var severity = document.createElement('span');
      severity.className = 'flag__sev flag__sev--' + flag.severity;
      severity.textContent = flag.severity;

      var text = document.createElement('span');
      text.className = 'flag__text';

      var title = document.createElement('strong');
      title.textContent = flag.pattern_name + ' · ' + flag.target;

      var detail = document.createElement('span');
      detail.textContent = (flag.details || '') + ' · ' + flag.flagged_at + ' · ' + flag.status;

      text.appendChild(title);
      text.appendChild(detail);
      item.appendChild(severity);
      item.appendChild(text);
      target.appendChild(item);
    });
  }

  function renderEvents(rows) {
    var target = document.querySelector('[data-event-rows]');
    if (!target) {
      return;
    }
    target.textContent = '';
    if (!rows.length) {
      var tr = document.createElement('tr');
      var td = document.createElement('td');
      td.colSpan = 6;
      var empty = document.createElement('div');
      empty.className = 'empty-state';
      var p = document.createElement('p');
      p.className = 'mb-0';
      p.textContent = 'No events match these filters.';
      empty.appendChild(p);
      td.appendChild(empty);
      tr.appendChild(td);
      target.appendChild(tr);
      return;
    }
    rows.forEach(function (event) {
      var tr = document.createElement('tr');

      var eventCell = document.createElement('td');
      eventCell.className = 'nowrap';
      var eventCode = document.createElement('span');
      eventCode.className = 'mono tiny';
      eventCode.textContent = event.event_type;
      eventCell.appendChild(eventCode);

      var userCell = document.createElement('td');
      var userWrap = document.createElement('div');
      userWrap.className = 'table-desc';
      var username = document.createElement('strong');
      username.textContent = event.username_typed || '—';
      var userId = document.createElement('span');
      userId.className = 'mono';
      userId.textContent = event.user_id || '';
      userWrap.appendChild(username);
      userWrap.appendChild(userId);
      userCell.appendChild(userWrap);

      var ipCell = document.createElement('td');
      ipCell.className = 'mono tiny nowrap';
      ipCell.textContent = event.ip_address;

      var timeCell = document.createElement('td');
      timeCell.className = 'nowrap tiny';
      timeCell.textContent = event.created_at;

      var detailCell = document.createElement('td');
      detailCell.className = 'tiny';
      detailCell.textContent = event.details || '—';

      var statusCell = document.createElement('td');
      var status = document.createElement('span');
      status.className = 'status status--' + event.status_class;
      status.textContent = event.status;
      statusCell.appendChild(status);

      tr.appendChild(eventCell);
      tr.appendChild(userCell);
      tr.appendChild(ipCell);
      tr.appendChild(timeCell);
      tr.appendChild(detailCell);
      tr.appendChild(statusCell);
      target.appendChild(tr);
    });
  }

  function refresh() {
    if (!endpoint) {
      return;
    }
    fetch(endpoint, {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (response) {
      if (response.status === 401) {
        window.location.replace(document.body.getAttribute('data-login-url') + '?expired=1');
        throw new Error('expired');
      }
      if (!response.ok) {
        throw new Error('request failed');
      }
      return response.json();
    }).then(function (data) {
      if (!data || !data.ok) {
        return;
      }
      var summary = data.summary || {};
      Object.keys(summary).forEach(function (key) {
        setStat(key, summary[key]);
      });
      if (data.chart) {
        buildChart(data.chart.labels || [], data.chart.values || []);
      }
      renderTopIps(data.top_ips || []);
      renderActiveBlocks(data.active_blocks || []);
      renderFlags((data.flags || []).map(function (flag) {
        flag.flagged_at = flag.flag_date || flag.flagged_at || '';
        return flag;
      }));
      renderEvents(data.events || []);
      var updated = document.querySelector('[data-admin-updated]');
      if (updated) {
        updated.textContent = 'Updated ' + data.generated_at;
      }
    }).catch(function () {
      var updated = document.querySelector('[data-admin-updated]');
      if (updated) {
        updated.textContent = 'Refresh failed — retrying';
      }
    });
  }

  window.setInterval(refresh, 60000);
}());
