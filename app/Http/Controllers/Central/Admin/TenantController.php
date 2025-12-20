<?php

namespace App\Http\Controllers\Central\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\Central\Tenant;
use App\Models\Central\Domain;
use DB;
use Auth;

use Spatie\DbDumper\Databases\MySql;
use Spatie\DbDumper\Compressors\GzipCompressor;
use File;

class TenantController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');

        $this->middleware(function ($request, $next) {
            if (!(Auth::user()->role == 'admin')) return redirect('/');
            return $next($request);
        });
    }

    /**
     * Show all resources
     */
    public function index(Request $request)
    {
        $search_status = $request->search_status;
        $search_domain_status = $request->search_domain_status;
        $search_domain = $request->search_domain;
        $search_client = $request->search_client;

        $tenants = Tenant::with('user', 'domain');

        if ($search_status == 'active') $tenants = $tenants->whereNull('deleted_at')->whereNull('blocked_at');
        if ($search_status == 'deleted') $tenants = $tenants->whereNotNull('deleted_at');
        if ($search_status == 'blocked') $tenants = $tenants->whereNotNull('blocked_at');

        if ($search_domain_status)
            $tenants = Tenant::whereHas('domain', function ($query) use ($search_domain_status) {
                if ($search_domain_status == 'connected') $query->whereNotNull('custom_domain_created_at');
                if ($search_domain_status == 'not_connected') $query->whereNull('custom_domain_created_at');
            });

        if ($search_domain)
            $tenants = Tenant::wherehas('domains', function ($query) use ($search_domain) {
                $query->where('domain', 'like', "%$search_domain%");
                    //->orWhere('clevada_subdomain', 'like', "%$search_domain%");
            });

        if ($search_client)
            $tenants = Tenant::wherehas('user', function ($query) use ($search_client) {
                $query->where('users.name', 'like', "%$search_client%")
                    ->orWhere('users.email', 'like', "%$search_client%")
                    ->orWhere('users.code', 'like', "%$search_client%");
            });

        $tenants = $tenants->orderByDesc('created_at')->paginate(25);

        return view('central.admin.index', [
            'view_file' => 'tenants.index',
            'active_menu' => 'tenants',
            'search_domain' => $search_domain,
            'search_status' => $search_status,
            'search_client' => $search_client,
            'search_domain_status' => $search_domain_status,
            'tenants' => $tenants,
        ]);
    }



    /**
     * Update resource
     */
    public function update(Request $request)
    {
        $tenant = Tenant::find($request->id);
        if (!$tenant) return redirect(route('central.admin.tenants'));

        $validator = Validator::make($request->all(), [
            'label' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect(route('central.admin.tenants'))
                ->withErrors($validator)
                ->withInput();
        }

        if (Tenant::where('label', $request->label)->where('user_id', $tenant->user_id)->where('id', '!=', $request->id)->exists()) return redirect(route('central.admin.tenants'))->with('error', 'duplicate_label');

        Tenant::where('id', $request->id)->update(['label' => $request->label]);

        return redirect(route('central.admin.tenants'))->with('success', 'updated');
    }


    /**
     * Show all archived spaces
     */
    public function archived(Request $request)
    {
        $search_terms = $request->search_terms;
        $search_type = $request->search_type;

        $spaces = DB::table('spaces')->where('is_archived', 1);

        if ($search_terms) $spaces = $spaces->where('title', 'like', "%$search_terms%");
        if ($search_type) $spaces = $spaces->where('type', $search_type);

        $spaces = $spaces->orderBy('title', 'asc')->paginate(25);

        return view('central.admin.account', [
            'view_file' => 'sites.archived',
            'active_menu' => 'config',
            'active_submenu' => 'spaces',
            'spaces' => $spaces,
            'search_terms' => $search_terms,
            'search_type' => $search_type,
        ]);
    }


    /**
     * Delete site
     */
    public function destroy(Request $request)
    {
        $tenant = Tenant::find($request->id);
        if (!$tenant) return redirect(route('central.admin.tenants'));

        if ($tenant->protected == 1) return redirect(route('central.admin.tenants'));

        $cPanelUser = config('nura.cPanelUser');
        $cPanelToken = config('nura.cPanelToken');
        $whmToken = config('nura.whmToken');

        $db_name = $tenant->tenancy_db_name;
        $db_user = config('nura.tenantDbUser');
        $db_password = config('nura.tenantDbPassword');

        Tenant::where('id', $request->id)->update(['deleted_at' => now()]);        

        if ($request->has('delete_permanently')) {

            // 1. BACKUP TENANT DATABSE
            $db_dump_file = $db_name . '_dump_' . date("Y-m-d_H-i-s") . '.sql.gz';
            $db_dump_path = '/home/levada/backup/deleted/' . date("Ym") . '/' . $tenant->id;
            if (!File::isDirectory($db_dump_path)) {
                File::makeDirectory($db_dump_path, 0777, true, true);
            }

            MySql::create()
                ->setDbName($db_name)
                ->setUserName($db_user)
                ->setPassword($db_password)
                ->useCompressor(new GzipCompressor())
                ->addExtraOption('--no-tablespaces')
                ->dumpToFile($db_dump_path . '/' . $db_dump_file);


            // 2. BACKUP TENANT PUBLIC FOLDERS
            $rootPath = realpath('/home/levada/public_html/tenants/' . $tenant->folder);
            $zipcreated = '/home/levada/backup/deleted/' . date("Ym") . '/' . $tenant->id . '/' . $tenant->folder . '.zip';
            $zip = new \ZipArchive();
            $zip->open($zipcreated, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

            // Create recursive directory iterator
            /** @var SplFileInfo[] $files */
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($rootPath),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($files as $file) {
                // Skip directories (they would be added automatically)
                if (!$file->isDir()) {
                    // Get real and relative path for current file
                    $filePath = $file->getRealPath();
                    $relativePath = substr($filePath, strlen($rootPath) + 1);

                    // Add current file to archive
                    $zip->addFile($filePath, $relativePath);
                }
            }
            $zip->close();


            // 3. DELETE TENANT DATABSE
            $cPanel_delete_database = "https://nura24.com:2087/json-api/cpanel?cpanel_jsonapi_user=levada&cpanel_jsonapi_apiversion=2&cpanel_jsonapi_module=MysqlFE&cpanel_jsonapi_func=deletedb&db=$db_name";
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
            $header[0] = "Authorization: whm root:$whmToken";
            curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
            curl_setopt($curl, CURLOPT_URL, $cPanel_delete_database);
            curl_exec($curl);
            curl_close($curl);


            // 4. DETELE TENANT SUBDOMAIN
            $subdomain = $tenant->domain->domain;

            $cPanel_delete_subdomain = "https://nura24.com:2087/json-api/cpanel?cpanel_jsonapi_user=levada&cpanel_jsonapi_apiversion=2&cpanel_jsonapi_module=SubDomain&cpanel_jsonapi_func=delsubdomain&domain=$subdomain";
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
            $header[0] = "Authorization: whm root:$whmToken";
            curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
            curl_setopt($curl, CURLOPT_URL, $cPanel_delete_subdomain);
            curl_exec($curl);
            curl_close($curl);
            
            Domain::where('tenant_id', $request->id)->delete();
            Tenant::where('id', $request->id)->delete();
        }

        return redirect(route('central.admin.tenants'))->with('success', 'deleted');
    }
}
