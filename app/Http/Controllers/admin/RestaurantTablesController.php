<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\AccountType;
use App\Models\RestaurantTables;
use App\Models\User;
use Http\Discovery\Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Intervention\Image\ImageManager;

class RestaurantTablesController extends Controller
{
    public function index(Request $request){
        $store_id= $request->input('store_id');
        if(empty($store_id)){
            return redirect(url('/admin/commercial_centers'));
        }
        $store = User::where("id", $store_id)
            ->where('deleted',  0)
            ->where('active', 1)
            // ->where('user_type_id', AccountType::COMMERCIAL_CENTER)
            // ->where('activity_type_id', 12)
            ->firstOrFail();
        $page_heading = "Restaurant Tables";
        $tables = RestaurantTables::orderBy('created_at', 'desc');
        $store_id= $request->input('store_id');
        if(!empty($store_id)){
            $tables = $tables->where('user_id', $store_id);
        }
        $tables = $tables->paginate(10);
        return view('admin.tables.index', compact('tables', 'page_heading', 'store_id'));
    }

    public function create(Request $request, $id= null){
        $page_heading = "Restaurant Table Create";
        $name         = '';
        $status       = '';
        $restaurant      = "";
        $activity_type_id = 12;
        $selected_store_id = $request->filled('store_id') ? $request->store_id : null;
        $stores = User::select('id', 'name as store_name')->Where(['deleted' => 0, 'active' => 1, 'activity_type_id'=>$activity_type_id])->get();
        if($selected_store_id){
            $restaurant = $selected_store_id;
            $stores = User::select('id', 'name as store_name')->Where(['deleted' => 0, 'active' => 1, 'id' =>$selected_store_id])->get();
        }
        if (!empty($id)){
            $table = RestaurantTables::findOrFail($id);
            $name = $table->name;
            $status = $table->status;
            $restaurant =  $table->user_id;
        }
        return view('admin.tables.create', compact('page_heading', 'id', 'name', 'restaurant', 'stores'));

    }
    public function store(Request $request){
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'store_id' => 'required',
            /*'status' => 'required'*/
        ], ['store_id.required' => 'Please select a Restaurant.']);
        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'errors'  => $validator->errors(),
                'message' => 'Please fix the form errors.',
            ], 422);
        }

        try {
            $id = $request->input('id');
            if($id){
                $table = RestaurantTables::findOrFail($id);
            } else {
                $table = new RestaurantTables();
            }
            $table->name = $request->input('name');
            /*$table->status = $request->input('status');*/
            $table->user_id = $request->input('store_id');
            $table->save();
            if(empty($id) || empty($table->qr_code) or !Storage::disk(config('global.upload_bucket'))->exists($table->qr_code)){
                $data = route('scan-qr.table', ['id' => $table->id]);
                $qrCodePath = 'qr-codes/table-' . $table->id . '.svg';
                $qrCodeSvg = QrCode::format('svg')->size(300)->generate($data);
                $qrCodeSvg = preg_replace('/<\?xml.*?\?>/', '', $qrCodeSvg);

                $fullSvg = <<<SVG
                <?xml version="1.0" encoding="UTF-8"?>
                <svg xmlns="http://www.w3.org/2000/svg" width="300" height="350">
                    <g transform="translate(0,0)">
                        $qrCodeSvg
                    </g>
                    <text x="150" y="330" font-size="20" text-anchor="middle" fill="black">{$table->name}</text>
                </svg>
                SVG;
                Storage::disk(config('global.upload_bucket'))->put($qrCodePath, $fullSvg);
                //Storage::disk(config('global.upload_bucket'))->put($qrCodePath, $qrCode);

                // Update the table with the QR code path
                $table->qr_code = $qrCodePath;
                $table->save();

            }

            return response()->json(['status'=>'success','message'=>'Restaurant Table created successfully.']);
        }catch (\Exception $e){
            echo $e->getMessage();
            return response()->json(['status' => 'error', 'message' => 'Unable to save the Table']);
        }


    }
    public function list(Request $request){
        
    }

    public function downloadQRCodePdf($id) {
        $table = RestaurantTables::findOrFail($id);

        if (empty($table->qr_code) or !Storage::disk(config('global.upload_bucket'))->exists($table->qr_code)) {

            $data = route('scan-qr.table', ['id' => $table->id]);
            $qrCodePath = 'qr-codes/table-' . $table->id . '.svg';
           
            $qrCodeSvg = QrCode::format('svg')->size(300)->generate($data);
            $qrCodeSvg = preg_replace('/<\?xml.*?\?>/', '', $qrCodeSvg);

            $fullSvg = <<<SVG
            <?xml version="1.0" encoding="UTF-8"?>
            <svg xmlns="http://www.w3.org/2000/svg" width="300" height="350">
                <g transform="translate(0,0)">
                    $qrCodeSvg
                </g>
                <text x="150" y="330" font-size="20" text-anchor="middle" fill="black">{$table->name}</text>
            </svg>
            SVG;
            Storage::disk(config('global.upload_bucket'))->put($qrCodePath, $fullSvg);

            // Save the QR code to storage
           // Storage::disk(config('global.upload_bucket'))->put($qrCodePath, $qrCode);

            // Update the table with the QR code path
            $table->qr_code = $qrCodePath;

            $table->save();
        }


        $svgPath = Storage::disk(config('global.upload_bucket'))->path($table->qr_code);


        return response()->file($svgPath, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="table-' . $table->id . '-qr-code.svg"'
        ]);
    }


    public function destroy($id){
        try {
            $table = RestaurantTables::findOrFail($id);
            if($table->orders->count() > 0){
                return response()->json([
                    'status'  => 'error',
                    'message'   => 'This restaurant table cannot be deleted because it has orders.'
                ]);
            }
            $table->delete();
            return response()->json([
                'status'  => true,
                'message'   => 'Restaurant Table deleted successfully.'
            ]);
        } catch(ModelNotFoundException $exception) {
            return response()->json([
                'status'  => 'error',
                'message'   => 'Unable to find out the Restaurant Table'
            ]);

        } catch (Exception $e){
            return response()->json([
                'status'  => 'error',
                'message'   => 'Unable to delete the Restaurant Table'
            ]);
        }
    }


    public function bulkTables(Request $request){
        $validator = Validator::make($request->all(), [
            'table_count' => 'required|integer|min:1',
            'store_id' => 'required'
            /*'status' => 'required'*/
        ], [
            'table_count.required' => 'Please enter the number of tables.',
            'store_id.required' => 'Please select a Restaurant.'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'errors'  => $validator->errors(),
                'message' => 'Please fix the form errors.',
            ], 422);
        }
        try {
            DB::beginTransaction();
            $table_count = $request->input('table_count');
            
            $existingCount = RestaurantTables::where('user_id', $request->input('store_id'))->count();
            for ($i=1; $i <= $table_count; $i++) {
                $table = new RestaurantTables();
                $tableNumber = $existingCount + $i;
                $table->name = "Table - ".$tableNumber;
                /*$table->status = $request->input('status');*/
                $table->user_id = $request->input('store_id');
                $table->save();

                $data = route('scan-qr.table', ['id' => $table->id]);
                $qrCodePath = 'qr-codes/table-' . $table->id . '.svg';
                //$qrCode = QrCode::format('svg')->size(300)->generate($data);
                $qrCodeSvg = QrCode::format('svg')->size(300)->generate($data);
                $qrCodeSvg = preg_replace('/<\?xml.*?\?>/', '', $qrCodeSvg);

                $fullSvg = <<<SVG
                <?xml version="1.0" encoding="UTF-8"?>
                <svg xmlns="http://www.w3.org/2000/svg" width="300" height="350">
                    <g transform="translate(0,0)">
                        $qrCodeSvg
                    </g>
                    <text x="150" y="330" font-size="20" text-anchor="middle" fill="black">{$table->name}</text>
                </svg>
                SVG;
                Storage::disk(config('global.upload_bucket'))->put($qrCodePath, $fullSvg);

                // Save the QR code to storage
               // Storage::disk(config('global.upload_bucket'))->put($qrCodePath, $qrCode);

                // Update the table with the QR code path
                $table->qr_code = $qrCodePath;
                $table->save();
            }
            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message'   => 'Restaurant Tables added successfully.'
            ]);
        }catch (\Exception $e){
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message'   => 'Unable to create the Tables'
            ]);
        }
    }

    public function downloadAllQRCodePdf(Request $request, $id){
        $tables = RestaurantTables::where("user_id", $id)->get();

        $name = User::find($id)->name;
        //return view('vendor.tables.qr_pdf', compact('tables', 'name'));
        // Generate the PDF using the view
        $pdf = Pdf::loadView('vendor.tables.qr_pdf', compact('tables', 'name'));

        // Return the PDF as a download
        return $pdf->download('restaurant-tables-qrcodes.pdf');
    }
}
