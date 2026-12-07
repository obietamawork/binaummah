<?php
// 🔐 Hardened Laporan Program Endpoint
// Provides filtered program listing + summary with security controls analogous to qris & donasi endpoints.

require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';
require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/ProgramDonasiModel.php';

ensure_session_started();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $scheme . ($_SERVER['HTTP_HOST'] ?? '');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self';");
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');
header('Access-Control-Allow-Origin: ' . $host);
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-CSRF-Token, Accept');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'Method Not Allowed']); exit; }

enforce_admin_authenticated(['admin','super_admin','superadmin']);
$role = strtolower($_SESSION['user_role'] ?? '');
$isSuperAdmin = in_array($role, ['superadmin','super_admin'], true);

// Rate limit
$now=time(); $rlKey='__rl_lpr_program'; if(!isset($_SESSION[$rlKey])) $_SESSION[$rlKey]=[]; $_SESSION[$rlKey]=array_filter($_SESSION[$rlKey],fn($v)=>($v['reset']??0)>$now); $bucket=&$_SESSION[$rlKey]['global']; if(!$bucket){$bucket=['count'=>0,'reset'=>$now+60];} $bucket['count']++; if($bucket['count']>30){ http_response_code(429); echo json_encode(['success'=>false,'message'=>'Terlalu banyak permintaan']); exit; }

function valid_date_p($d){ return preg_match('~^20\d{2}-\d{2}-\d{2}$~',$d)?$d:''; }
function audit_export_p($endpoint,$count,$filters,$role,$userId){ $line=date('Y-m-d H:i:s')."\tEXPORT\t$endpoint\trole=$role\tuser=$userId\tcount=$count\tfilters=".json_encode($filters,JSON_UNESCAPED_UNICODE)."\n"; @file_put_contents(__DIR__.'/../../../logs/security.log',$line,FILE_APPEND|LOCK_EX); }

try {
    $summaryOnly = isset($_GET['summary_only']) && $_GET['summary_only']=='1';
    $page = max(1,(int)($_GET['page'] ?? 1));
    $rawLimit=(int)($_GET['limit'] ?? 10); $limit=min(100,max(1,$rawLimit));
    $status = substr((string)($_GET['status'] ?? 'all'),0,20);
    $kategori = substr((string)($_GET['kategori'] ?? 'all'),0,20);
    $search = substr(trim((string)($_GET['search'] ?? '')),0,64);
    $beranda = substr((string)($_GET['beranda'] ?? 'all'),0,10);
    $startDate = valid_date_p($_GET['start_date'] ?? '');
    $endDate = valid_date_p($_GET['end_date'] ?? '');
    if($startDate && $endDate && $startDate>$endDate){ $t=$startDate;$startDate=$endDate;$endDate=$t; }
    $sort = substr((string)($_GET['sort'] ?? 'tanggal_dibuat'),0,32);
    $direction = strtolower((string)($_GET['direction'] ?? 'desc'))==='asc'?'asc':'desc';
    $exportMode = isset($_GET['export']) && $_GET['export']=='1';
    if($exportMode){ $csrf=$_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''; if(!validate_csrf_token($csrf)) $exportMode=false; if($exportMode){ $page=1; $limit=$isSuperAdmin?500:300; } }

    // Build filters for model
    $filters=[];
    if($status !== '' && $status !== 'all') $filters['status']=$status;
    if($kategori !== '' && $kategori !== 'all') $filters['kategori_id']=ctype_digit($kategori)?(int)$kategori:$kategori;
    if($search !== '') $filters['search']=$search;
    if($beranda !== '' && $beranda !== 'all'){ $filters['tampil_beranda']= in_array(strtolower($beranda),['1','true','ya','yes'],true)?1:0; }
    if($startDate) $filters['start_date']=$startDate; if($endDate) $filters['end_date']=$endDate;
    $filters['sort']=$sort; $filters['direction']=$direction;

    $model = new ProgramDonasiModel();

    if ($summaryOnly) {
        // Use stats approach: reuse getAllPrograms with large limit but constrained
        $res = $model->getAllPrograms($filters, 1, 500); // cap
        $data = $res['data'] ?? [];
        $totPrograms = is_array($data)?count($data):0;
        $totalTarget = 0; $totalCollected=0; $active=0; $completed=0; $nonactive=0; $totalDonors=0;
        foreach ($data as $p){
            $totalTarget += (int)($p['target_nominal'] ?? 0);
            $totalCollected += (int)($p['collected_amount'] ?? $p['terkumpul'] ?? 0);
            $totalDonors += (int)($p['donor_count'] ?? $p['jumlah_donatur'] ?? 0);
            $st=strtolower($p['status'] ?? ''); if($st==='aktif') $active++; elseif($st==='selesai') $completed++; elseif($st==='nonaktif') $nonactive++;
        }
        echo json_encode(['success'=>true,'data'=>[
            'summary'=>[
                'total_programs'=>$totPrograms,
                'active_programs'=>$active,
                'completed_programs'=>$completed,
                'nonactive_programs'=>$nonactive,
                'total_target'=>$totalTarget,
                'total_collected'=>$totalCollected,
                'total_donors'=>$totalDonors,
                'collection_percentage'=>$totalTarget>0?round(($totalCollected/$totalTarget)*100,2):0,
                'last_updated'=>date('Y-m-d H:i:s')
            ],
            'role'=>$role
        ]]);
        exit;
    }

    $res = $model->getAllPrograms($filters, $page, $limit);
    $programs = $res['data'] ?? [];
    $totalRecords = $res['pagination']['total_records'] ?? (is_array($programs)?count($programs):0);

    // Transform minimal public fields for laporan (avoid leaking large descriptions if not needed)
    $out=[]; $ids=[]; $sumTarget=0; $sumCollected=0; $sumDonors=0; $active=0; $completed=0; $nonactive=0;
    foreach ($programs as $p){
        $ids[] = (int)$p['id'];
        $collected = (int)($p['collected_amount'] ?? $p['terkumpul'] ?? 0);
        $target = (int)($p['target_nominal'] ?? $p['target_donasi'] ?? 0);
        $donors = (int)($p['donor_count'] ?? $p['jumlah_donatur'] ?? 0);
        $statusLower = strtolower($p['status'] ?? ''); if($statusLower==='aktif') $active++; elseif($statusLower==='selesai') $completed++; elseif($statusLower==='nonaktif') $nonactive++;
        $sumTarget += $target; $sumCollected += $collected; $sumDonors += $donors;
        $out[] = [
            'id'=>(int)$p['id'],
            'judul'=>$p['judul'] ?? '',
            'kategori'=> $p['nama_kategori'] ?? '',
            'target_nominal'=>$target,
            'collected_amount'=>$collected,
            'donor_count'=>$donors,
            'status'=>$p['status'] ?? '',
            'tanggal_dibuat'=>$p['tanggal_dibuat'] ?? '',
            'percentage'=>$target>0?round(($collected/$target)*100,2):0
        ];
    }
    sort($ids); $integrityHash = hash('sha256', implode(':',$ids).':'.count($ids));

    $totalPages = $exportMode ? 1 : ($limit? (int)ceil($totalRecords/$limit) : 1);
    $summary=[
        'total_programs'=>$totalRecords,
        'active_programs'=>$active,
        'completed_programs'=>$completed,
        'nonactive_programs'=>$nonactive,
        'total_target'=>$sumTarget,
        'total_collected'=>$sumCollected,
        'total_donors'=>$sumDonors,
        'collection_percentage'=>$sumTarget>0?round(($sumCollected/$sumTarget)*100,2):0,
        'last_updated'=>date('Y-m-d H:i:s')
    ];

    if($exportMode){ audit_export_p('laporan/program', count($out), $filters, $role, $_SESSION['user_id'] ?? 0); }

    echo json_encode(['success'=>true,'data'=>[
        'summary'=>$summary,
        'programs'=>$out,
        'pagination'=>[
            'page'=>$page,
            'per_page'=>$limit,
            'total_pages'=>$totalPages,
            'total_records'=>$totalRecords
        ],
        'role'=>$role,
        'export_mode'=>$exportMode,
        'integrity_hash'=>$integrityHash
    ]]);
} catch (Exception $e) {
    http_response_code(500); echo json_encode(['success'=>false,'message'=>'Server error']);
}
?>
