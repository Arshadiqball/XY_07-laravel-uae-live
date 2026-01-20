<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CommissionController extends Controller
{
    public function index(){
        $page_heading = "Commissions";
        $commissions  = Commission::orderBy("created_at", "desc")->paginate(10);
        return view('admin.commission.index', compact('page_heading', 'commissions'));
    }

    public function create($id=null) {
        $page_heading = "Create Commission";
        $amount_from = "";
        $amount_to = "";
        $commission_type = "";
        $commission_value = "";
        if(!empty($id)){
            $page_heading = "Edit Commission";
            $commission = Commission::findOrFail($id);
            $amount_from = $commission->amount_from;
            $amount_to = $commission->amount_to;
            $commission_type = $commission->commission_type;
            $commission_value = $commission->commission_value;
        }
        return view('admin.commission.create', compact('page_heading', 'id', 'amount_from', 'amount_to', 'commission_type', 'commission_value'));
    }
    public function store(Request $request) {
        try {
            // Validate the request
            $validatedData = $request->validate([
                'amount_from' => 'required|numeric|min:0',
                'amount_to' => 'nullable|numeric|gt:amount_from',
                'commission_value' => 'required|numeric|min:0',
            ]);

            if(!empty($request->id)){
                $commission = Commission::findOrFail($request->id);
            } else {
                $commission = new Commission();
            }

            $commission['amount_from'] = $validatedData['amount_from'];
            $commission['amount_to'] = $validatedData['amount_to'];
            $commission['commission_value'] = $validatedData['commission_value'];
            $commission->save();

            return response()->json([
                'status'=>'success',
                'message' => 'Commission added successfully.'
            ], 201);

        } catch (ValidationException $e) {
            // Return validation errors in JSON format
            return response()->json([
                "status"=>"error",
                'errors' => $e->errors()
            ],422
            );
        }
    }
    public function destroy($id) {
        try {
            // Find the commission by ID
            $commission = Commission::findOrFail($id);

            // Delete the commission
            $commission->delete();

            // Return a success response
            return response()->json(['status'=>true, 'message' => 'Commission deleted successfully.'], 200);

        } catch (ModelNotFoundException $e) {
            // Handle case where the commission is not found
            return response()->json(['status'=>'error', 'message' => 'Commission not found.'], 404);

        } catch (\Exception $e) {
            // Handle other exceptions
            return response()->json(['status'=>'error', 'message' => 'An error occurred while deleting the commission.'], 500);
        }

    }
}
