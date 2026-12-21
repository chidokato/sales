<?php

namespace App\Http\Controllers;

use App\Models\SharedDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PDO;
use Exception;

class SharedDatabaseController extends Controller
{
    /**
     * Display a listing of the shared databases.
     */
    public function index()
    {
        $databases = SharedDatabase::latest()->get();
        return view('admin.databases.index', compact('databases'));
    }

    public function projects(Request $request)
    {
        $input = $request->query('q', '');
        $search = is_string($input) ? trim(mb_substr($input, 0, 150)) : '';
        $terms = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $projects = null;
        try {
            $projects = SharedDatabase::table('posts')
                ->select('id', 'name', 'address')
                ->where(fn ($query) => $query->where('sort_by', 'Product')->orWhereNull('sort_by'))
                ->when($terms !== [], function ($query) use ($terms) {
                    foreach ($terms as $term) {
                        $pattern = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
                        $query->where(function ($match) use ($term, $pattern) {
                            $match->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                                ->orWhereRaw("address LIKE ? ESCAPE '!'", [$pattern]);
                            if (preg_match('/^#?([0-9]{1,18})$/D', $term, $id)) {
                                $match->orWhere('id', (int) $id[1]);
                            }
                        });
                    }
                })
                ->orderByDesc('id')
                ->paginate(30)
                ->withQueryString();
        } catch (Exception $exception) {
            report($exception);
        }

        $visibilityReady = Schema::hasTable('project_home_visibility');
        $visibility = collect();
        if ($projects !== null && $projects->count()) {
            $ids = $projects->pluck('id');
            foreach ([
                \App\Models\ProjectUnitLocator::query(),
                \App\Models\ProjectFloorplan::query(),
                \App\Models\ProjectMapConfig::where('is_active', true),
                \App\Models\ProjectInventoryConfig::where('is_active', true),
            ] as $query) {
                foreach ($query->whereIn('project_id', $ids)->distinct()->pluck('project_id') as $id) {
                    $visibility->put($id, true);
                }
            }
            if ($visibilityReady) {
                foreach (DB::table('project_home_visibility')->whereIn('project_id', $ids)->pluck('visible', 'project_id') as $id => $visible) {
                    $visibility->put($id, (bool) $visible);
                }
            }
        }

        return view('admin.databases.projects', compact('projects', 'search', 'visibility', 'visibilityReady'));
    }

    public function updateHomeVisibility(Request $request, int $projectId)
    {
        $validated = $request->validate(['visible' => 'required|boolean']);
        abort_unless(Schema::hasTable('project_home_visibility'), 503);
        abort_unless(SharedDatabase::table('posts')->where('id', $projectId)->exists(), 404);

        DB::table('project_home_visibility')->upsert(
            [['project_id' => $projectId, 'visible' => (bool) $validated['visible']]],
            ['project_id'],
            ['visible']
        );

        return response()->noContent();
    }

    /**
     * Store a newly created shared database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'host' => 'required|string|max:255',
            'port' => 'required|numeric',
            'database' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'nullable|string',
            'shared_tables' => 'required',
            'is_active' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);

        // Xử lý danh sách bảng dùng chung
        if (is_string($validated['shared_tables'])) {
            $tables = array_filter(array_map('trim', explode(',', $validated['shared_tables'])));
        } else {
            $tables = (array) $validated['shared_tables'];
        }

        $validated['shared_tables'] = array_values(array_unique($tables));
        $validated['connection_key'] = 'shared_' . Str::slug($validated['database']) . '_' . Str::random(4);
        $validated['is_active'] = $request->has('is_active') ? true : false;

        SharedDatabase::create($validated);

        return redirect()->route('admin.databases.index')
            ->with('success', 'Đã thêm cấu hình Cơ sở dữ liệu dùng chung thành công!');
    }

    /**
     * Update the specified shared database.
     */
    public function update(Request $request, $id)
    {
        $sharedDb = SharedDatabase::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'host' => 'required|string|max:255',
            'port' => 'required|numeric',
            'database' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'nullable|string',
            'shared_tables' => 'required',
            'is_active' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);

        if (is_string($validated['shared_tables'])) {
            $tables = array_filter(array_map('trim', explode(',', $validated['shared_tables'])));
        } else {
            $tables = (array) $validated['shared_tables'];
        }

        $validated['shared_tables'] = array_values(array_unique($tables));
        $validated['is_active'] = $request->has('is_active') ? true : false;

        $sharedDb->update($validated);

        return redirect()->route('admin.databases.index')
            ->with('success', 'Đã cập nhật cấu hình dùng chung thành công!');
    }

    /**
     * Remove the specified shared database.
     */
    public function destroy($id)
    {
        $sharedDb = SharedDatabase::findOrFail($id);
        $sharedDb->delete();

        return redirect()->route('admin.databases.index')
            ->with('success', 'Đã xóa cấu hình Cơ sở dữ liệu dùng chung!');
    }

    /**
     * Toggle active status.
     */
    public function toggleStatus($id)
    {
        $sharedDb = SharedDatabase::findOrFail($id);
        $sharedDb->is_active = !$sharedDb->is_active;
        $sharedDb->save();

        $statusText = $sharedDb->is_active ? 'Đã kích hoạt' : 'Đã tạm dừng';
        return back()->with('success', "{$statusText} cấu hình dùng chung '{$sharedDb->name}'!");
    }

    /**
     * Test connection via AJAX.
     */
    public function testConnection(Request $request)
    {
        $host = $request->input('host', '127.0.0.1');
        $port = $request->input('port', '3306');
        $database = $request->input('database');
        $username = $request->input('username', 'root');
        $password = $request->input('password', '');

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
            $pdo = new PDO($dsn, $username, $password ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 3,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Kết nối thành công đến database '{$database}'!",
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi kết nối: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Fetch all tables from remote/external DB via AJAX.
     */
    public function fetchTables(Request $request)
    {
        $host = $request->input('host', '127.0.0.1');
        $port = $request->input('port', '3306');
        $database = $request->input('database');
        $username = $request->input('username', 'root');
        $password = $request->input('password', '');

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
            $pdo = new PDO($dsn, $username, $password ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 3,
            ]);

            $stmt = $pdo->query('SHOW TABLES');
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

            return response()->json([
                'success' => true,
                'tables' => $tables,
                'message' => 'Lấy danh sách bảng thành công!',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi đọc bảng: ' . $e->getMessage(),
                'tables' => [],
            ], 422);
        }
    }

    /**
     * Fetch paginated data of a shared table via AJAX.
     */
    public function fetchTableData(Request $request, $id)
    {
        $sharedDb = SharedDatabase::findOrFail($id);
        $allowedTables = $sharedDb->shared_tables ?? [];

        $table = trim((string) $request->query('table', $allowedTables[0] ?? ''));
        if ($table === '' || !in_array($table, $allowedTables, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Bảng không hợp lệ hoặc không nằm trong danh sách bảng được dùng chung.',
            ], 422);
        }

        $perPage = max(5, min(100, (int) $request->query('per_page', 15)));
        $page = max(1, (int) $request->query('page', 1));
        $search = trim((string) $request->query('search', ''));

        try {
            $conn = $sharedDb->registerConnection();
            $dbConn = DB::connection($conn);

            $safeTable = str_replace('`', '``', $table);
            $columnRows = $dbConn->select("SHOW COLUMNS FROM `{$safeTable}`");
            $columns = array_map(fn ($col) => $col->Field, $columnRows);

            $query = $dbConn->table($table);

            if ($search !== '' && !empty($columns)) {
                $query->where(function ($q) use ($columns, $search) {
                    foreach ($columns as $col) {
                        $q->orWhere($col, 'LIKE', '%' . $search . '%');
                    }
                });
            }

            // Order by first column desc if it looks like an id/primary key, otherwise natural order
            if (!empty($columns) && in_array('id', $columns, true)) {
                $query->orderByDesc('id');
            }

            $paginator = $query->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'success' => true,
                'table' => $table,
                'columns' => $columns,
                'rows' => $paginator->items(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể tải dữ liệu bảng: ' . $e->getMessage(),
            ], 422);
        }
    }
}
