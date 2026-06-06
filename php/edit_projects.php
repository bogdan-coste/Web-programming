<?php

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$user       = getCurrentUser();
$isLoggedIn = true;

$pageTitle = 'Edit Projects - Project Management System';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <header style="text-align: center; margin-bottom: 24px;">
        <h2>Edit Project</h2>
        <p style="color: var(--text-muted, #6b7280);">
            Select a project from the list to edit its details.
            Changes are saved via <strong>vanilla AJAX</strong> (no jQuery).
        </p>
    </header>

    <div id="edit-message" style="max-width: 700px; margin: 0 auto 16px; display: none;"></div>

    <div style="max-width: 700px; margin: 0 auto;">
        <form id="edit-project-form" novalidate>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="project-select"><strong>Select Project:</strong></label>
                    <select id="project-select" name="project_select">
                        <option value="">— Choose a project —</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="edit-id">Project ID:</label>
                    <input type="text" id="edit-id" readonly disabled
                           style="background: var(--bg-muted, #f3f4f6); color: var(--text-muted, #6b7280);">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="edit-project-name">Project Name:</label>
                    <input type="text" id="edit-project-name" name="project_name"
                           maxlength="100" placeholder="Project name" disabled>
                </div>
            </div>

            <div class="form-row multi-col">
                <div class="form-group">
                    <label for="edit-ref-code">Reference Code:</label>
                    <input type="text" id="edit-ref-code" name="reference_code"
                           maxlength="50" placeholder="e.g. PRJ-2026-001" disabled>
                </div>
                <div class="form-group">
                    <label for="edit-version">Version:</label>
                    <input type="number" id="edit-version" name="version"
                           min="1" max="100" value="1" disabled>
                </div>
            </div>

            <div class="form-row multi-col">
                <div class="form-group">
                    <label for="edit-priority">Priority:</label>
                    <select id="edit-priority" name="priority" disabled>
                        <option value="low">Low</option>
                        <option value="med">Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit-status">Status:</label>
                    <select id="edit-status" name="status" disabled>
                        <option value="activ">Active</option>
                        <option value="inactiv">Inactive</option>
                        <option value="in_lucru">In Progress</option>
                    </select>
                </div>
            </div>

            <div class="form-row multi-col">
                <div class="form-group">
                    <label for="edit-team-members">Team Members:</label>
                    <input type="number" id="edit-team-members" name="team_members"
                           min="1" max="100" value="1" disabled>
                </div>
                <div class="form-group">
                    <label for="edit-department">Department:</label>
                    <input type="text" id="edit-department" name="department"
                           maxlength="100" placeholder="e.g. IT, HR" disabled>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="edit-description">Description:</label>
                    <textarea id="edit-description" name="description" rows="4"
                              maxlength="500" placeholder="Project description" disabled></textarea>
                </div>
            </div>

            <div class="form-actions" style="display: flex; gap: 12px; justify-content: center; margin-top: 20px;">
                <button type="button" id="btn-save" class="btn btn-primary" disabled>
                    &#128190; Save Changes
                </button>
                <button type="button" id="btn-reset" class="btn btn-muted" disabled>
                    &#8634; Reset
                </button>
            </div>

        </form>
    </div>

    <div style="text-align: center; margin-top: 32px;">
        <a href="/first-page.php" class="btn btn-muted">&#8592; Back to Dashboard</a>
    </div>
</main>

<script>
(function () {
    'use strict';

    var API_BASE = '/api/project_crud.php';

    var projectSelect  = document.getElementById('project-select');
    var btnSave        = document.getElementById('btn-save');
    var btnReset       = document.getElementById('btn-reset');
    var messageDiv     = document.getElementById('edit-message');

    var fieldIds = [
        'edit-project-name',
        'edit-ref-code',
        'edit-version',
        'edit-priority',
        'edit-status',
        'edit-team-members',
        'edit-department',
        'edit-description'
    ];

    var dirty = false;
    var originalData = {};
    var currentProjectId = 0;
    var ignoreSelectChange = false;

    function showMessage(text, type) {
        type = type || 'info';
        messageDiv.textContent = text;
        messageDiv.className = 'alert alert-' + type;
        messageDiv.style.display = 'block';

        if (type !== 'error') {
            setTimeout(function () {
                messageDiv.style.display = 'none';
            }, 5000);
        }
    }

    function hideMessage() {
        messageDiv.style.display = 'none';
    }

    function setFieldsEnabled(enabled) {
        fieldIds.forEach(function (fid) {
            var el = document.getElementById(fid);
            if (el) {
                el.disabled = !enabled;
            }
        });
    }

    function getFormData() {
        return {
            id:              currentProjectId,
            project_name:    document.getElementById('edit-project-name').value,
            reference_code:  document.getElementById('edit-ref-code').value,
            version:         parseInt(document.getElementById('edit-version').value, 10) || 1,
            priority:        document.getElementById('edit-priority').value,
            status:          document.getElementById('edit-status').value,
            team_members:    parseInt(document.getElementById('edit-team-members').value, 10) || 1,
            department:      document.getElementById('edit-department').value,
            description:     document.getElementById('edit-description').value
        };
    }

    function populateForm(data) {
        document.getElementById('edit-id').value             = data.id || '';
        document.getElementById('edit-project-name').value   = data.project_name || '';
        document.getElementById('edit-ref-code').value       = data.reference_code || '';
        document.getElementById('edit-version').value        = data.version || 1;
        document.getElementById('edit-priority').value       = data.priority || 'med';
        document.getElementById('edit-status').value         = data.status || 'activ';
        document.getElementById('edit-team-members').value   = data.team_members || 1;
        document.getElementById('edit-department').value     = data.department || '';
        document.getElementById('edit-description').value    = data.description || '';

        originalData = {
            project_name:    data.project_name || '',
            reference_code:  data.reference_code || '',
            version:         parseInt(data.version, 10) || 1,
            priority:        data.priority || 'med',
            status:          data.status || 'activ',
            team_members:    parseInt(data.team_members, 10) || 1,
            department:      data.department || '',
            description:     data.description || ''
        };
    }

    function isFormDirty() {
        var current = getFormData();

        return (
            current.project_name   !== originalData.project_name   ||
            current.reference_code !== originalData.reference_code ||
            current.version        !== originalData.version        ||
            current.priority       !== originalData.priority       ||
            current.status         !== originalData.status         ||
            current.team_members   !== originalData.team_members   ||
            current.department     !== originalData.department     ||
            current.description    !== originalData.description
        );
    }

    function updateDirtyState() {
        dirty = isFormDirty();
        btnSave.disabled = !dirty;
        btnReset.disabled = !dirty;
    }

    function markClean() {
        var current = getFormData();
        originalData = {
            project_name:    current.project_name,
            reference_code:  current.reference_code,
            version:         current.version,
            priority:        current.priority,
            status:          current.status,
            team_members:    current.team_members,
            department:      current.department,
            description:     current.description
        };
        dirty = false;
        btnSave.disabled = true;
        btnReset.disabled = true;
    }

    function loadProjectList() {
        fetch(API_BASE + '?action=list', {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        })
        .then(function (resp) { return resp.json(); })
        .then(function (json) {
            if (!json.success) {
                showMessage('Failed to load project list: ' + (json.error || 'Unknown error'), 'error');
                return;
            }

            while (projectSelect.options.length > 1) {
                projectSelect.remove(1);
            }

            if (!json.data || json.data.length === 0) {
                projectSelect.options[0].textContent = '— No projects available —';
                return;
            }

            json.data.forEach(function (p) {
                var opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = '#' + p.id + ' — ' + p.project_name;
                projectSelect.appendChild(opt);
            });
        })
        .catch(function (err) {
            console.error('Error loading project list:', err);
            showMessage('Network error loading project list.', 'error');
        });
    }

    function loadProject(projectId) {
        hideMessage();

        setFieldsEnabled(false);
        document.getElementById('edit-id').value = 'Loading...';

        fetch(API_BASE + '?action=get&id=' + projectId, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        })
        .then(function (resp) { return resp.json(); })
        .then(function (json) {
            if (!json.success) {
                showMessage(json.error || 'Failed to load project.', 'error');
                resetFormToEmpty();
                return;
            }

            currentProjectId = json.data.id;
            populateForm(json.data);
            setFieldsEnabled(true);
            markClean();
        })
        .catch(function (err) {
            console.error('Error loading project:', err);
            showMessage('Network error loading project data.', 'error');
            resetFormToEmpty();
        });
    }

    function resetFormToEmpty() {
        currentProjectId = 0;
        document.getElementById('edit-id').value = '';
        document.getElementById('edit-project-name').value = '';
        document.getElementById('edit-ref-code').value = '';
        document.getElementById('edit-version').value = '1';
        document.getElementById('edit-priority').value = 'med';
        document.getElementById('edit-status').value = 'activ';
        document.getElementById('edit-team-members').value = '1';
        document.getElementById('edit-department').value = '';
        document.getElementById('edit-description').value = '';

        setFieldsEnabled(false);
        originalData = {};
        dirty = false;
        btnSave.disabled = true;
        btnReset.disabled = true;
    }

    function saveProject() {
        hideMessage();

        var data = getFormData();

        btnSave.disabled = true;
        btnSave.textContent = 'Saving...';

        fetch(API_BASE + '?action=update', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        })
        .then(function (resp) { return resp.json(); })
        .then(function (json) {
            if (!json.success) {
                showMessage(json.error || 'Failed to save project.', 'error');
                btnSave.disabled = false;
                btnSave.textContent = '\uD83D\uDCBE Save Changes';
                return;
            }

            if (json.data) {
                populateForm(json.data);
                originalData = {
                    project_name:    json.data.project_name || '',
                    reference_code:  json.data.reference_code || '',
                    version:         parseInt(json.data.version, 10) || 1,
                    priority:        json.data.priority || 'med',
                    status:          json.data.status || 'activ',
                    team_members:    parseInt(json.data.team_members, 10) || 1,
                    department:      json.data.department || '',
                    description:     json.data.description || ''
                };
            }

            markClean();
            showMessage(json.message || 'Project saved successfully.', 'success');

            updateSelectOption(data.id, data.project_name);
        })
        .catch(function (err) {
            console.error('Error saving project:', err);
            showMessage('Network error saving project.', 'error');
            btnSave.disabled = !dirty;
            btnSave.textContent = '\uD83D\uDCBE Save Changes';
        });
    }

    function updateSelectOption(projectId, newName) {
        for (var i = 0; i < projectSelect.options.length; i++) {
            if (parseInt(projectSelect.options[i].value, 10) === projectId) {
                projectSelect.options[i].textContent = '#' + projectId + ' \u2014 ' + newName;
                break;
            }
        }
    }

    function handleProjectSwitch(newProjectId) {
        if (!dirty) {
            if (newProjectId) {
                loadProject(newProjectId);
            } else {
                resetFormToEmpty();
            }
            return;
        }

        var confirmed = confirm(
            'You have unsaved changes to project #' + currentProjectId + '.\n\n' +
            'Click OK to save changes before switching,\n' +
            'or Cancel to discard changes and switch anyway.'
        );

        if (confirmed) {
            var data = getFormData();

            fetch(API_BASE + '?action=update', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(function (resp) { return resp.json(); })
            .then(function (json) {
                if (json.success) {
                    showMessage('Changes saved automatically.', 'success');
                    if (json.data) {
                        updateSelectOption(data.id, json.data.project_name);
                    }
                } else {
                    showMessage('Could not save: ' + (json.error || 'Unknown error'), 'error');
                }

                if (newProjectId) {
                    loadProject(newProjectId);
                } else {
                    resetFormToEmpty();
                }
            })
            .catch(function () {
                showMessage('Network error during auto-save.', 'error');
                if (newProjectId) {
                    loadProject(newProjectId);
                } else {
                    resetFormToEmpty();
                }
            });
        } else {
            if (newProjectId) {
                loadProject(newProjectId);
            } else {
                resetFormToEmpty();
            }
        }
    }

    projectSelect.addEventListener('change', function () {
        var selectedId = parseInt(this.value, 10) || 0;

        if (selectedId === currentProjectId) {
            return;
        }

        handleProjectSwitch(selectedId);
    });

    fieldIds.forEach(function (fid) {
        var el = document.getElementById(fid);
        if (!el) return;

        el.addEventListener('input', updateDirtyState);
        el.addEventListener('change', updateDirtyState);
    });

    btnSave.addEventListener('click', function () {
        if (dirty && currentProjectId > 0) {
            saveProject();
        }
    });

    btnReset.addEventListener('click', function () {
        if (!dirty) return;

        if (confirm('Discard all unsaved changes and revert to the last saved version?')) {
            loadProject(currentProjectId);
            showMessage('Changes discarded — reverted to last saved version.', 'info');
        }
    });

    window.addEventListener('beforeunload', function (e) {
        if (dirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    loadProjectList();

})();
</script>

<style>
.alert {
    padding: 12px 16px;
    border-radius: 6px;
    font-weight: 500;
}
.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
.alert-info {
    background: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
}

.form-row {
    margin-bottom: 16px;
}
.form-row.multi-col {
    display: flex;
    gap: 12px;
}
.form-row.multi-col .form-group {
    flex: 1;
}
.form-group.full-width {
    width: 100%;
}
.form-group label {
    display: block;
    margin-bottom: 4px;
    font-weight: 500;
}
.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid var(--border, #d1d5db);
    border-radius: 6px;
    font-size: 0.95rem;
    box-sizing: border-box;
}
.form-group input:disabled,
.form-group select:disabled,
.form-group textarea:disabled {
    background: var(--bg-muted, #f3f4f6);
    color: var(--text-muted, #6b7280);
    cursor: not-allowed;
}
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--accent, #d9534f);
    box-shadow: 0 0 0 2px rgba(217, 83, 79, 0.2);
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
}
</style>

</body>
</html>
