<?php
// pages/car_tech.php - إدارة التقنيات العامة (مستقل عن السيارات) - نسخة مطورة مع محرك بحث ذكي مستقل لكل حقل
session_start();
include '../Includes/db_config.php';
include '../Includes/functions.php';

if (!isLoggedIn()) {
    redirect('../index.php');
    exit();
}

// ===== معالج AJAX للبحث الذكي مع تحديد الحقل =====
if (isset($_GET['ajax']) && $_GET['ajax'] == 'search_tech') {
    header('Content-Type: application/json; charset=utf-8');
    $keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
    $search_field = isset($_GET['field']) ? $_GET['field'] : 'all'; // name, description, all
    $exclude_id = isset($_GET['exclude_id']) ? intval($_GET['exclude_id']) : 0;
    
    $response = [];
    if (mb_strlen($keyword) >= 1) {
        $like = '%' . $keyword . '%';
        
        if ($search_field === 'name') {
            $where = "tech_name LIKE ?";
            $params = [$like];
            $types = 's';
        } elseif ($search_field === 'description') {
            $where = "tech_description LIKE ?";
            $params = [$like];
            $types = 's';
        } else {
            $where = "(tech_name LIKE ? OR tech_description LIKE ?)";
            $params = [$like, $like];
            $types = 'ss';
        }
        
        if ($exclude_id > 0) {
            $where .= " AND tech_id != ?";
            $params[] = $exclude_id;
            $types .= 'i';
        }
        
        $sql = "SELECT tech_id, tech_name, tech_description FROM technologies 
                WHERE $where
                ORDER BY tech_name LIMIT 10";
        $stmt = prepared_query($conn, $sql, $types, $params);
        if ($stmt) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $response[] = [
                    'id' => $row['tech_id'],
                    'name' => $row['tech_name'],
                    'description' => $row['tech_description']
                ];
            }
            $stmt->close();
        }
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit();
}

// ===== معالجة إضافة تقنية جديدة =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_tech'])) {
    $tech_name = sanitize($_POST['tech_name']);
    $tech_description = sanitize($_POST['tech_description']);
    
    if (!empty($tech_name)) {
        $check_sql = "SELECT tech_id FROM technologies WHERE tech_name = ?";
        $check_stmt = prepared_query($conn, $check_sql, 's', [$tech_name]);
        if ($check_stmt && $check_stmt->get_result()->num_rows > 0) {
            displayAlert('يوجد تقنية بنفس الاسم مسبقاً', 'warning');
        } else {
            $sql = "INSERT INTO technologies (tech_name, tech_description) VALUES (?, ?)";
            $stmt = prepared_query($conn, $sql, 'ss', [$tech_name, $tech_description]);
            if ($stmt) {
                displayAlert('تم إضافة التقنية بنجاح', 'success');
            } else {
                displayAlert('خطأ: ' . mysqli_error($conn), 'error');
            }
        }
    } else {
        displayAlert('اسم التقنية مطلوب', 'error');
    }
    redirect('car_tech.php');
    exit();
}

// ===== معالجة تحديث تقنية =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_tech'])) {
    $tech_id = intval($_POST['tech_id']);
    $tech_name = sanitize($_POST['tech_name']);
    $tech_description = sanitize($_POST['tech_description']);
    
    if (!empty($tech_name) && $tech_id > 0) {
        $sql = "UPDATE technologies SET tech_name = ?, tech_description = ? WHERE tech_id = ?";
        $stmt = prepared_query($conn, $sql, 'ssi', [$tech_name, $tech_description, $tech_id]);
        if ($stmt) {
            displayAlert('تم تحديث التقنية بنجاح', 'success');
        } else {
            displayAlert('خطأ: ' . mysqli_error($conn), 'error');
        }
    } else {
        displayAlert('جميع الحقول مطلوبة', 'error');
    }
    redirect('car_tech.php');
    exit();
}

// ===== معالجة حذف تقنية =====
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $tech_id = intval($_GET['delete']);
    $sql = "DELETE FROM technologies WHERE tech_id = ?"; 
    $stmt = prepared_query($conn, $sql, 'i', [$tech_id]);
    if ($stmt) {
        displayAlert('تم حذف التقنية بنجاح', 'success');
    } else {
        displayAlert('خطأ: ' . mysqli_error($conn), 'error');
    }
    redirect('car_tech.php');
    exit();
}

$sql = "SELECT * FROM technologies ORDER BY tech_name";
$result = mysqli_query($conn, $sql);

$pageTitle = 'إدارة التقنيات';
include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<div class="content">
    <button class="mobile-menu-btn" onclick="toggleSidebar()">☰ القائمة</button>

    <div class="content-header">
        <h1>🛠️ إدارة التقنيات</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo getInitials($_SESSION['full_name']); ?></div>
            <div><?php echo htmlspecialchars($_SESSION['full_name']); ?></div> 
        </div>
    </div>

    <?php echo getAlert(); ?>

    <!-- ========== إضافة تقنية جديدة ========== -->
    <div class="card">
        <div class="card-header"><h2>➕ إضافة تقنية جديدة</h2></div>
        <div class="card-body">
            <form method="post" id="addTechForm" autocomplete="off">
                <input type="hidden" name="add_tech" value="1">
                <div class="form-grid">
                    <!-- حقل اسم التقنية -->
                    <div class="form-group" style="position: relative;">
                        <label>اسم التقنية <span style="color:red;">*</span></label>
                        <input type="text" name="tech_name" id="techNameInput" class="form-control" required placeholder="مثال: نظام الوسائد الهوائية" autocomplete="off">
                        <div class="smart-suggestions" id="addNameSuggestions"></div>
                        <div class="suggestions-loading" id="addNameLoading" style="display:none;"><span class="spinner-sm"></span> جاري البحث...</div>
                    </div>
                    <!-- حقل وصف التقنية -->
                    <div class="form-group" style="position: relative;">
                        <label>وصف التقنية</label>
                        <input type="text" name="tech_description" id="techDescInput" class="form-control" placeholder="مثال: 7 وسائد هوائية" autocomplete="off">
                        <div class="smart-suggestions" id="addDescSuggestions"></div>
                        <div class="suggestions-loading" id="addDescLoading" style="display:none;"><span class="spinner-sm"></span> جاري البحث...</div>
                    </div>
                </div>
                <div class="save-container" style="justify-content: flex-start; gap: 10px;">
                    <button type="submit" class="save-btn">➕ إضافة</button>
                    <span class="hint-text" id="addHint" style="display:none;">💡 تظهر الاقتراحات أثناء الكتابة لتجنب التكرار</span>
                </div>
            </form>
        </div>
    </div>

    <!-- ========== قائمة التقنيات ========== -->
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <h2>📋 قائمة التقنيات</h2>
            <div class="search-box-container">
                <div class="smart-search-wrapper">
                    <span class="search-icon-inside">🔍</span>
                    <input type="text" id="tableSearchInput" class="form-control smart-search-input" placeholder="ابحث عن تقنية... (بحث فوري)" autocomplete="off">
                    <button class="clear-search-btn" id="clearSearchBtn" style="display:none;" title="مسح البحث">✕</button>
                </div>
                <span class="search-results-count" id="searchCount"></span>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table" id="techTable">
                    <thead>
                        <tr>
                            <th style="width: 50px;">م</th>
                            <th>اسم التقنية</th>
                            <th>الوصف</th>
                            <th style="width: 120px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="techTableBody">
                        <?php if (mysqli_num_rows($result) == 0): ?>
                            <tr id="noDataRow">
                                <td colspan="4" class="empty-state">
                                    <div class="empty-state-icon">📭</div>
                                    <p>لا توجد تقنيات مضافة بعد</p>
                                    <small>ابدأ بإضافة أول تقنية من النموذج أعلاه</small>
                                </td>
                            </tr>
                        <?php else: $i = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr class="tech-row" data-id="<?php echo $row['tech_id']; ?>" data-name="<?php echo htmlspecialchars($row['tech_name'], ENT_QUOTES); ?>" data-description="<?php echo htmlspecialchars($row['tech_description'], ENT_QUOTES); ?>">
                                <td class="row-index"><?php echo $i++; ?></td>
                                <td class="tech-name-cell"><span class="tech-badge"><?php echo htmlspecialchars($row['tech_name']); ?></span></td>
                                <td class="tech-desc-cell"><?php echo htmlspecialchars($row['tech_description'] ?: '—'); ?></td>
                                <td class="action-cell">
                                    <button class="btn btn-sm btn-edit" onclick="openEditModal(<?php echo $row['tech_id']; ?>, '<?php echo htmlspecialchars(addslashes($row['tech_name']), ENT_QUOTES); ?>', '<?php echo htmlspecialchars(addslashes($row['tech_description']), ENT_QUOTES); ?>')" title="تعديل">✏️</button>
                                    <a href="?delete=<?php echo $row['tech_id']; ?>" class="btn btn-sm btn-delete" onclick="return confirmDelete(event, '<?php echo htmlspecialchars(addslashes($row['tech_name']), ENT_QUOTES); ?>');" title="حذف">🗑️</a>
                                </td>
                            </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="no-search-results" id="noSearchResults" style="display:none;">
                <div class="empty-state-icon">🔎</div>
                <p>لا توجد نتائج تطابق بحثك</p>
                <small>جرب كلمة أخرى أو <a href="#" onclick="clearTableSearch(); return false;">عرض الكل</a></small>
            </div>
        </div>
    </div>
</div>

<!-- ========== مودال التعديل ========== -->
<div class="modal-overlay" id="editModal" style="display:none;">
    <div class="modal-box">
        <div class="modal-header">
            <h3>✏️ تعديل التقنية</h3>
            <button class="modal-close" onclick="closeEditModal()">✕</button>
        </div>
        <div class="modal-body">
            <form method="post" id="editTechForm" autocomplete="off">
                <input type="hidden" name="edit_tech" value="1">
                <input type="hidden" name="tech_id" id="editTechId">
                <div class="form-group" style="position: relative;">
                    <label>اسم التقنية <span style="color:red;">*</span></label>
                    <input type="text" name="tech_name" id="editTechName" class="form-control" required placeholder="اسم التقنية" autocomplete="off">
                    <div class="smart-suggestions" id="editNameSuggestions"></div>
                </div>
                <div class="form-group" style="position: relative;">
                    <label>وصف التقنية</label>
                    <input type="text" name="tech_description" id="editTechDesc" class="form-control" placeholder="وصف التقنية" autocomplete="off">
                    <div class="smart-suggestions" id="editDescSuggestions"></div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-cancel" onclick="closeEditModal()">إلغاء</button>
                    <button type="submit" class="btn btn-save">💾 حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.smart-search-wrapper { position: relative; display: flex; align-items: center; min-width: 280px; }
.search-icon-inside { position: absolute; right: 12px; font-size: 16px; pointer-events: none; z-index: 2; }
.smart-search-input { padding-right: 40px !important; padding-left: 35px !important; border-radius: 30px !important; border: 2px solid #e0e0e0 !important; transition: all 0.3s ease !important; font-size: 14px !important; height: 42px !important; width: 100% !important; background: #f9fafb !important; }
.smart-search-input:focus { border-color: #4a90d9 !important; box-shadow: 0 0 0 3px rgba(74, 144, 217, 0.1) !important; background: #fff !important; outline: none !important; }
.clear-search-btn { position: absolute; left: 8px; background: none; border: none; color: #999; cursor: pointer; font-size: 16px; padding: 5px 8px; border-radius: 50%; transition: all 0.2s; z-index: 2; }
.clear-search-btn:hover { background: #eee; color: #555; }
.search-box-container { display: flex; align-items: center; gap: 10px; }
.search-results-count { font-size: 13px; color: #666; white-space: nowrap; background: #f0f4ff; padding: 4px 12px; border-radius: 15px; font-weight: 500; }

.smart-suggestions { position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 1px solid #e0e0e0; border-top: none; border-radius: 0 0 12px 12px; box-shadow: 0 8px 25px rgba(0,0,0,0.12); z-index: 1000; max-height: 250px; overflow-y: auto; display: none; }
.smart-suggestions.active { display: block; }
.suggestion-item { padding: 12px 16px; cursor: pointer; border-bottom: 1px solid #f5f5f5; transition: all 0.15s; display: flex; align-items: center; gap: 10px; }
.suggestion-item:last-child { border-bottom: none; }
.suggestion-item:hover, .suggestion-item.active { background: #f0f7ff; }
.suggestion-item .sugg-icon { font-size: 18px; }
.suggestion-item .sugg-main { font-weight: 600; color: #2c3e50; }
.suggestion-item .sugg-sub { font-size: 12px; color: #888; margin-right: auto; }
.suggestion-item .sugg-badge { font-size: 10px; background: #e8f4e8; color: #2e7d32; padding: 2px 8px; border-radius: 10px; }
.suggestions-loading { position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 1px solid #e0e0e0; border-top: none; border-radius: 0 0 12px 12px; padding: 12px 16px; text-align: center; color: #888; font-size: 13px; z-index: 1000; }
.spinner-sm { display: inline-block; width: 16px; height: 16px; border: 2px solid #ddd; border-top-color: #4a90d9; border-radius: 50%; animation: spin 0.6s linear infinite; vertical-align: middle; margin-left: 5px; }
@keyframes spin { to { transform: rotate(360deg); } }

.tech-row { transition: all 0.25s ease; }
.tech-row.hidden-row { display: none; }
.tech-badge { display: inline-block; background: #eef2ff; color: #4a56e2; padding: 5px 14px; border-radius: 20px; font-weight: 600; font-size: 13px; transition: all 0.2s; }
.tech-row:hover .tech-badge { background: #dde3ff; transform: translateX(-3px); }

.action-cell { display: flex; gap: 6px; justify-content: center; }
.btn-edit, .btn-delete { padding: 6px 10px !important; border-radius: 8px !important; font-size: 14px !important; transition: all 0.2s; border: none; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
.btn-edit { background: #e3f2fd; color: #1976d2; }
.btn-edit:hover { background: #bbdefb; transform: scale(1.08); }
.btn-delete { background: #ffebee; color: #c62828; }
.btn-delete:hover { background: #ffcdd2; transform: scale(1.08); }

.modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.55); z-index: 9999; display: flex; align-items: center; justify-content: center; animation: fadeIn 0.2s ease; }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
.modal-box { background: #fff; border-radius: 16px; width: 90%; max-width: 550px; box-shadow: 0 20px 50px rgba(0,0,0,0.25); animation: slideUp 0.3s ease; }
@keyframes slideUp { from { transform: translateY(30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
.modal-header { display: flex; justify-content: space-between; align-items: center; padding: 20px 24px; border-bottom: 1px solid #eee; }
.modal-header h3 { margin: 0; font-size: 18px; color: #2c3e50; }
.modal-close { background: none; border: none; font-size: 20px; color: #999; cursor: pointer; padding: 5px 10px; border-radius: 8px; transition: all 0.2s; }
.modal-close:hover { background: #f5f5f5; color: #333; }
.modal-body { padding: 24px; }
.modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
.btn-cancel { background: #f5f5f5; color: #666; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; transition: all 0.2s; }
.btn-cancel:hover { background: #e0e0e0; }
.btn-save { background: #4a90d9; color: #fff; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.2s; }
.btn-save:hover { background: #3a7bc8; transform: translateY(-1px); }

.empty-state { text-align: center; padding: 40px 20px !important; }
.empty-state-icon { font-size: 50px; margin-bottom: 10px; }
.empty-state p { font-size: 16px; color: #555; margin: 5px 0; }
.empty-state small { color: #999; }
.no-search-results { text-align: center; padding: 30px; display: none; }
.no-search-results .empty-state-icon { font-size: 40px; }
.no-search-results a { color: #4a90d9; text-decoration: underline; cursor: pointer; }
.hint-text { font-size: 12px; color: #888; align-self: center; }

@media (max-width: 768px) {
    .smart-search-wrapper { min-width: 200px; }
    .card-header { flex-direction: column; align-items: flex-start; }
    .search-box-container { width: 100%; }
}
</style>

<script>
// ==================== إعداد المتغيرات العامة ====================
const addNameInput     = document.getElementById('techNameInput');
const addDescInput     = document.getElementById('techDescInput');
const addNameSuggest   = document.getElementById('addNameSuggestions');
const addDescSuggest   = document.getElementById('addDescSuggestions');
const addNameLoading   = document.getElementById('addNameLoading');
const addDescLoading   = document.getElementById('addDescLoading');
const addHint          = document.getElementById('addHint');

const editNameInput    = document.getElementById('editTechName');
const editDescInput    = document.getElementById('editTechDesc');
const editNameSuggest  = document.getElementById('editNameSuggestions');
const editDescSuggest  = document.getElementById('editDescSuggestions');

const tableSearchInput = document.getElementById('tableSearchInput');
const clearSearchBtn   = document.getElementById('clearSearchBtn');
const searchCount      = document.getElementById('searchCount');
const techTableBody    = document.getElementById('techTableBody');
const noSearchResults  = document.getElementById('noSearchResults');

let activeContext = null; // { input, suggestionsDiv, loadingDiv, field }
let activeSuggestionIndex = -1;
let searchTimers = {};

// ==================== دوال الاقتراحات الخاصة بكل حقل ====================
function setActiveContext(context) {
    if (activeContext && activeContext.suggestionsDiv) {
        activeContext.suggestionsDiv.classList.remove('active');
        if (activeContext.loadingDiv) activeContext.loadingDiv.style.display = 'none';
    }
    activeContext = context;
    activeSuggestionIndex = -1;
}

function fetchSuggestions(query, context) {
    // context: { input, suggestionsDiv, loadingDiv, field }
    if (!query || query.trim().length === 0) {
        if (context.loadingDiv) context.loadingDiv.style.display = 'none';
        context.suggestionsDiv.classList.remove('active');
        context.suggestionsDiv.innerHTML = '';
        return;
    }

    let excludeId = 0;
    if (context.input === editNameInput || context.input === editDescInput) {
        excludeId = document.getElementById('editTechId').value;
    }

    if (context.loadingDiv) context.loadingDiv.style.display = 'block';
    context.suggestionsDiv.classList.remove('active');

    let url = 'car_tech.php?ajax=search_tech&q=' + encodeURIComponent(query) + '&field=' + context.field;
    if (excludeId > 0) url += '&exclude_id=' + excludeId;

    fetch(url)
        .then(res => res.json())
        .then(data => {
            if (context.loadingDiv) context.loadingDiv.style.display = 'none';
            if (!data || data.length === 0) {
                context.suggestionsDiv.classList.remove('active');
                context.suggestionsDiv.innerHTML = '';
                return;
            }

            setActiveContext(context);
            activeSuggestionIndex = -1;
            let html = '';
            data.forEach((item, index) => {
                // عرض يعتمد على نوع الحقل
                if (context.field === 'name') {
                    // حقل الاسم: يظهر الاسم بارز والوصف ثانوي
                    html += `
                    <div class="suggestion-item" data-index="${index}" data-id="${item.id}" 
                         data-name="${escapeHtml(item.name)}" data-description="${escapeHtml(item.description || '')}"
                         onclick="selectSuggestion(this)" onmouseenter="setActiveSuggestion(${index})">
                        <span class="sugg-icon">🏷️</span>
                        <span>
                            <span class="sugg-main">${highlightMatch(item.name, query)}</span>
                            ${item.description ? `<br><span class="sugg-sub">${highlightMatch(item.description, query)}</span>` : ''}
                        </span>
                        <span class="sugg-badge">موجود</span>
                    </div>`;
                } else {
                    // حقل الوصف: يظهر الوصف بارز والاسم ثانوي
                    html += `
                    <div class="suggestion-item" data-index="${index}" data-id="${item.id}" 
                         data-name="${escapeHtml(item.name)}" data-description="${escapeHtml(item.description || '')}"
                         onclick="selectSuggestion(this)" onmouseenter="setActiveSuggestion(${index})">
                        <span class="sugg-icon">📝</span>
                        <span>
                            <span class="sugg-main">${highlightMatch(item.description || '—', query)}</span>
                            ${item.name ? `<br><span class="sugg-sub">الاسم: ${highlightMatch(item.name, query)}</span>` : ''}
                        </span>
                        <span class="sugg-badge">موجود</span>
                    </div>`;
                }
            });
            context.suggestionsDiv.innerHTML = html;
            context.suggestionsDiv.classList.add('active');
        })
        .catch(err => {
            console.error(err);
            if (context.loadingDiv) context.loadingDiv.style.display = 'none';
        });
}

function selectSuggestion(element) {
    const name = element.getAttribute('data-name');
    const desc = element.getAttribute('data-description');
    if (!activeContext) return;
    
    if (activeContext.field === 'name') {
        // ملء حقل الاسم فقط
        if (activeContext.input === addNameInput || activeContext.input === editNameInput) {
            activeContext.input.value = name;
        }
    } else if (activeContext.field === 'description') {
        // ملء حقل الوصف فقط
        if (activeContext.input === addDescInput || activeContext.input === editDescInput) {
            activeContext.input.value = desc;
        }
    }
    
    activeContext.suggestionsDiv.classList.remove('active');
    activeContext = null;
}

function setActiveSuggestion(index) {
    if (!activeContext) return;
    const items = activeContext.suggestionsDiv.querySelectorAll('.suggestion-item');
    items.forEach(item => item.classList.remove('active'));
    if (index >= 0 && index < items.length) items[index].classList.add('active');
    activeSuggestionIndex = index;
}

function handleKeyboard(e) {
    if (!activeContext || !activeContext.suggestionsDiv.classList.contains('active')) return;
    const items = activeContext.suggestionsDiv.querySelectorAll('.suggestion-item');
    if (items.length === 0) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        activeSuggestionIndex = Math.min(activeSuggestionIndex + 1, items.length - 1);
        setActiveSuggestion(activeSuggestionIndex);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        activeSuggestionIndex = Math.max(activeSuggestionIndex - 1, 0);
        setActiveSuggestion(activeSuggestionIndex);
    } else if (e.key === 'Enter') {
        if (activeSuggestionIndex >= 0 && activeSuggestionIndex < items.length) {
            e.preventDefault();
            selectSuggestion(items[activeSuggestionIndex]);
        }
    } else if (e.key === 'Escape') {
        activeContext.suggestionsDiv.classList.remove('active');
        activeContext = null;
    }
}

// ربط حقول الإدخال بالسياق المناسب
function bindSmartSearch(input, suggestionsDiv, loadingDiv, field) {
    input.addEventListener('input', function() {
        const query = this.value.trim();
        clearTimeout(searchTimers[input.id]);
        if (query.length === 0) {
            if (loadingDiv) loadingDiv.style.display = 'none';
            suggestionsDiv.classList.remove('active');
            return;
        }
        addHint.style.display = 'inline';
        searchTimers[input.id] = setTimeout(() => {
            fetchSuggestions(query, { input, suggestionsDiv, loadingDiv, field });
        }, 300);
    });

    input.addEventListener('keydown', handleKeyboard);

    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !suggestionsDiv.contains(e.target) && (!loadingDiv || !loadingDiv.contains(e.target))) {
            suggestionsDiv.classList.remove('active');
            if (loadingDiv) loadingDiv.style.display = 'none';
            if (activeContext && activeContext.input === input) activeContext = null;
        }
    });
}

// ربط جميع حقول البحث الذكي مع تحديد الحقل المستهدف
bindSmartSearch(addNameInput, addNameSuggest, addNameLoading, 'name');
bindSmartSearch(addDescInput, addDescSuggest, addDescLoading, 'description');
bindSmartSearch(editNameInput, editNameSuggest, null, 'name');
bindSmartSearch(editDescInput, editDescSuggest, null, 'description');

// ==================== بحث الجدول ====================
if (tableSearchInput) {
    tableSearchInput.addEventListener('input', function() {
        const q = this.value.trim();
        clearTimeout(searchTimers['tableSearch']);
        clearSearchBtn.style.display = q.length > 0 ? 'block' : 'none';
        searchTimers['tableSearch'] = setTimeout(() => filterTable(q), 200);
    });
    clearSearchBtn.addEventListener('click', () => {
        tableSearchInput.value = '';
        clearSearchBtn.style.display = 'none';
        filterTable('');
    });
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            tableSearchInput.focus();
            tableSearchInput.select();
        }
        if (e.key === 'Escape' && document.activeElement === tableSearchInput) {
            tableSearchInput.value = '';
            clearSearchBtn.style.display = 'none';
            filterTable('');
        }
    });
}

function filterTable(query) {
    const rows = techTableBody.querySelectorAll('.tech-row');
    let count = 0;
    const lowerQ = query.toLowerCase();
    rows.forEach(row => {
        const name = (row.getAttribute('data-name') || '').toLowerCase();
        const desc = (row.getAttribute('data-description') || '').toLowerCase();
        if (query === '' || name.includes(lowerQ) || desc.includes(lowerQ)) {
            row.classList.remove('hidden-row');
            count++;
            row.querySelector('.row-index').textContent = count;
        } else {
            row.classList.add('hidden-row');
        }
    });
    const total = rows.length;
    searchCount.textContent = query ? `(${count} من ${total})` : (total > 0 ? `(${total} تقنية)` : '');
    noSearchResults.style.display = (query !== '' && count === 0) ? 'block' : 'none';
    document.querySelector('.table-responsive').style.display = (query !== '' && count === 0) ? 'none' : 'block';
}

function clearTableSearch() {
    tableSearchInput.value = '';
    clearSearchBtn.style.display = 'none';
    filterTable('');
}

// ==================== المودال ====================
function openEditModal(id, name, desc) {
    document.getElementById('editTechId').value = id;
    editNameInput.value = name;
    editDescInput.value = desc || '';
    document.getElementById('editModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    editNameInput.focus();
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
    document.body.style.overflow = '';
    editNameSuggest.classList.remove('active');
    editDescSuggest.classList.remove('active');
    activeContext = null;
}

document.addEventListener('click', e => { if (e.target === document.getElementById('editModal')) closeEditModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && document.getElementById('editModal').style.display === 'flex') closeEditModal(); });

function confirmDelete(event, techName) {
    const ok = confirm(`هل أنت متأكد من حذف التقنية "${techName}"؟`);
    if (!ok) { event.preventDefault(); return false; }
    const btn = event.target.closest('.btn-delete');
    if (btn) { btn.style.opacity = '0.6'; btn.style.pointerEvents = 'none'; btn.textContent = '⏳'; }
    return true;
}

// دوال مساعدة
function highlightMatch(text, query) {
    if (!query) return escapeHtml(text);
    const escaped = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return escapeHtml(text).replace(new RegExp(`(${escaped})`, 'gi'), '<mark style="background:#fff176;padding:1px 3px;border-radius:3px;">$1</mark>');
}
function escapeHtml(text) {
    const d = document.createElement('div');
    d.textContent = text;
    return d.innerHTML;
}

// تهيئة
document.addEventListener('DOMContentLoaded', () => {
    const total = techTableBody.querySelectorAll('.tech-row').length;
    if (total > 0) searchCount.textContent = `(${total} تقنية)`;
    console.log('🚀 البحث الذكي المستقل جاهز | كل حقل له اقتراحاته الخاصة');
});
</script>

<?php include '../Includes/footer.php'; ?>