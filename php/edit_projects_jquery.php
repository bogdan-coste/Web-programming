<?php

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$user       = getCurrentUser();
$isLoggedIn = true;

$pageTitle = 'Edit Projects (jQuery) - Project Management System';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <header style="text-align: center; margin-bottom: 24px;">
        <h2>Edit Project (jQuery)</h2>
        <p style="color: var(--text-muted, #6b7280);">
            Select a project from the list to edit its details.
            Changes are saved via <strong>jQuery AJAX</strong>.
        </p>
    </header>

    <div id="edit-jquery-message" style="max-width: 700px; margin: 0 auto 16px; display: none;"></div>

    <div style="max-width: 700px; margin: 0 auto;">
        <form id="edit-jquery-form" novalidate>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="jq-project-select"><strong>Select Project:</strong></label>
                    <select id="jq-project-select" name="project_select">
                        <option value="">— Choose a project —</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="jq-edit-id">Project ID:</label>
                    <input type="text" id="jq-edit-id" readonly disabled
                           style="background: var(--bg-muted, #f3f4f6); color: var(--text-muted, #6b7280);">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="jq-edit-project-name">Project Name:</label>
                    <input type="text" id="jq-edit-project-name" name="project_name"
                           maxlength="100" placeholder="Project name" disabled>
                </div>
            </div>

            <div class="form-row multi-col">
                <div class="form-group">
                    <label for="jq-edit-ref-code">Reference Code:</label>
                    <input type="text" id="jq-edit-ref-code" name="reference_code"
                           maxlength="50" placeholder="e.g. PRJ-2026-001" disabled>
                </div>
                <div class="form-group">
                    <label for="jq-edit-version">Version:</label>
                    <input type="number" id="jq-edit-version" name="version"
                           min="1" max="100" value="1" disabled>
                </div>
            </div>

            <div class="form-row multi-col">
                <div class="form-group">
                    <label for="jq-edit-priority">Priority:</label>
                    <select id="jq-edit-priority" name="priority" disabled>
                        <option value="low">Low</option>
                        <option value="med">Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="jq-edit-status">Status:</label>
                    <select id="jq-edit-status" name="status" disabled>
                        <option value="activ">Active</option>
                        <option value="inactiv">Inactive</option>
                        <option value="in_lucru">In Progress</option>
                    </select>
                </div>
            </div>

            <div class="form-row multi-col">
                <div class="form-group">
                    <label for="jq-edit-team-members">Team Members:</label>
                    <input type="number" id="jq-edit-team-members" name="team_members"
                           min="1" max="100" value="1" disabled>
                </div>
                <div class="form-group">
                    <label for="jq-edit-department">Department:</label>
                    <input type="text" id="jq-edit-department" name="department"
                           maxlength="100" placeholder="e.g. IT, HR" disabled>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="jq-edit-description">Description:</label>
                    <textarea id="jq-edit-description" name="description" rows="4"
                              maxlength="500" placeholder="Project description" disabled></textarea>
                </div>
            </div>

            <div class="form-actions" style="display: flex; gap: 12px; justify-content: center; margin-top: 20px;">
                <button type="button" id="jq-btn-save" class="btn btn-primary" disabled>
                    &#128190; Save Changes
                </button>
                <button type="button" id="jq-btn-reset" class="btn btn-muted" disabled>
                    &#8634; Reset
                </button>
            </div>

        </form>
    </div>

    <div style="text-align: center; margin-top: 32px;">
        <a href="/edit_projects.php" class="btn btn-muted">Vanilla JS Version</a>
        <a href="/first-page.php" class="btn btn-muted">&#8592; Back to Dashboard</a>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function () {
    'use strict';

    var API_BASE = '/api/project_crud.php';

    var $projectSelect  = $('#jq-project-select');
    var $btnSave        = $('#jq-btn-save');
    var $btnReset       = $('#jq-btn-reset');
    var $messageDiv     = $('#edit-jquery-message');

    var fieldSelectors = [
        '#jq-edit-project-name',
        '#jq-edit-ref-code',
        '#jq-edit-version',
        '#jq-edit-priority',
        '#jq-edit-status',
        '#jq-edit-team-members',
        '#jq-edit-department',
        '#jq-edit-description'
    ];

    var dirty           = false;
    var originalData    = {};
    var currentProjectId = 0;

    function showMessage(text, type) {
        type = type || 'info';
        $messageDiv.text(text).attr('class', 'alert alert-' + type).show();
        if (type !== 'error') {
            setTimeout(function () { $messageDiv.hide(); }, 5000);
        }
    }

    function hideMessage() {
        $messageDiv.hide();
    }

    function setFieldsEnabled(enabled) {
        $.each(fieldSelectors, function (i, sel) {
            $(sel).prop('disabled', !enabled);
        });
    }

    function getFormData() {
        return {
            id:              currentProjectId,
            project_name:    $('#jq-edit-project-name').val(),
            reference_code:  $('#jq-edit-ref-code').val(),
            version:         parseInt($('#jq-edit-version').val(), 10) || 1,
            priority:        $('#jq-edit-priority').val(),
            status:          $('#jq-edit-status').val(),
            team_members:    parseInt($('#jq-edit-team-members').val(), 10) || 1,
            department:      $('#jq-edit-department').val(),
            description:     $('#jq-edit-description').val()
        };
    }

    function populateForm(data) {
        $('#jq-edit-id').val(data.id || '');
        $('#jq-edit-project-name').val(data.project_name || '');
        $('#jq-edit-ref-code').val(data.reference_code || '');
        $('#jq-edit-version').val(data.version || 1);
        $('#jq-edit-priority').val(data.priority || 'med');
        $('#jq-edit-status').val(data.status || 'activ');
        $('#jq-edit-team-members').val(data.team_members || 1);
        $('#jq-edit-department').val(data.department || '');
        $('#jq-edit-description').val(data.description || '');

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
        $btnSave.prop('disabled', !dirty);
        $btnReset.prop('disabled', !dirty);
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
        $btnSave.prop('disabled', true);
        $btnReset.prop('disabled', true);
    }

    function loadProjectList() {
        $.getJSON(API_BASE, { action: 'list' })
            .done(function (json) {
                if (!json.success) {
                    showMessage('Failed to load project list: ' + (json.error || 'Unknown error'), 'error');
                    return;
                }

                $projectSelect.find('option:gt(0)').remove();

                if (!json.data || json.data.length === 0) {
                    $projectSelect.find('option:first').text('— No projects available —');
                    return;
                }

                $.each(json.data, function (i, p) {
                    $projectSelect.append($('<option>').val(p.id).text('#' + p.id + ' — ' + p.project_name));
                });
            })
            .fail(function (jqxhr, textStatus, errorThrown) {
                console.error('Error loading project list:', textStatus, errorThrown);
                showMessage('Network error loading project list.', 'error');
            });
    }

    function loadProject(projectId) {
        hideMessage();
        setFieldsEnabled(false);
        $('#jq-edit-id').val('Loading...');

        $.getJSON(API_BASE, { action: 'get', id: projectId })
            .done(function (json) {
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
            .fail(function (jqxhr, textStatus, errorThrown) {
                console.error('Error loading project:', textStatus, errorThrown);
                showMessage('Network error loading project data.', 'error');
                resetFormToEmpty();
            });
    }

    function resetFormToEmpty() {
        currentProjectId = 0;
        $('#jq-edit-id').val('');
        $('#jq-edit-project-name').val('');
        $('#jq-edit-ref-code').val('');
        $('#jq-edit-version').val('1');
        $('#jq-edit-priority').val('med');
        $('#jq-edit-status').val('activ');
        $('#jq-edit-team-members').val('1');
        $('#jq-edit-department').val('');
        $('#jq-edit-description').val('');

        setFieldsEnabled(false);
        originalData = {};
        dirty = false;
        $btnSave.prop('disabled', true);
        $btnReset.prop('disabled', true);
    }

    function saveProject() {
        hideMessage();

        var data = getFormData();

        $btnSave.prop('disabled', true).text('Saving...');

        $.ajax({
            url: API_BASE + '?action=update',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            dataType: 'json'
        })
        .done(function (json) {
            if (!json.success) {
                showMessage(json.error || 'Failed to save project.', 'error');
                $btnSave.prop('disabled', false).text('\uD83D\uDCBE Save Changes');
                return;
            }

            if (json.data) {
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
        .fail(function (jqxhr, textStatus, errorThrown) {
            console.error('Error saving project:', textStatus, errorThrown);
            showMessage('Network error saving project.', 'error');
            $btnSave.prop('disabled', !dirty).text('\uD83D\uDCBE Save Changes');
        });
    }

    function updateSelectOption(projectId, newName) {
        $projectSelect.find('option').each(function () {
            if (parseInt($(this).val(), 10) === projectId) {
                $(this).text('#' + projectId + ' — ' + newName);
                return false;
            }
        });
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

            $.ajax({
                url: API_BASE + '?action=update',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(data),
                dataType: 'json'
            })
            .done(function (json) {
                if (json.success) {
                    showMessage('Changes saved automatically.', 'success');
                    updateSelectOption(data.id, json.data.project_name);
                } else {
                    showMessage('Could not save: ' + (json.error || 'Unknown error'), 'error');
                }

                if (newProjectId) {
                    loadProject(newProjectId);
                } else {
                    resetFormToEmpty();
                }
            })
            .fail(function () {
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

    $projectSelect.on('change', function () {
        var selectedId = parseInt($(this).val(), 10) || 0;

        if (selectedId === currentProjectId) {
            return;
        }

        handleProjectSwitch(selectedId);
    });

    $.each(fieldSelectors, function (i, sel) {
        $(sel).on('input change', updateDirtyState);
    });

    $btnSave.on('click', function () {
        if (dirty && currentProjectId > 0) {
            saveProject();
        }
    });

    $btnReset.on('click', function () {
        if (!dirty) return;

        if (confirm('Discard all unsaved changes and revert to the last saved version?')) {
            loadProject(currentProjectId);
            showMessage('Changes discarded — reverted to last saved version.', 'info');
        }
    });

    $(window).on('beforeunload', function () {
        if (dirty) {
            return 'You have unsaved changes.';
        }
    });

    loadProjectList();

});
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
