<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Helpers\Helper;
use Illuminate\Support\Facades\Hash;
use Str, DB;

class AuthController extends Controller
{
    // Return the admin-login view.
    public function adminLogin(){
        return view('admin-login');
    }

    // Return the customer-registration view.
    public function customerRegistration(){
        return view('customer-registration');
    }

    // Return the admin-registration view.
    public function adminRegistration(){
        return view('admin-registration');
    }

    // Save Admin data with validation
    public function adminData(Request $request){
        $error_key =  Str::random(16);
        Log::info(["AuthController => admin_data", "error_id" => $error_key]);

        // Define validation rules here
        try{
            $rules = [
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255',
                'password' => 'required|string|min:6|max:255',
            ];

            // Define custom error messages
            $customMessages = [
                'first_name.required' => 'Please enter a first name.',
                'first_name.string' => 'Survey name must be a string.',
                'last_name.required' => 'first enter a last name.',
                'last_name.string' => 'last name must be a string.',
                'email.required' => 'Please enter an email address.',
                'email.string' => 'Email must be a string.',
                'email.email' => 'Please enter a valid email address.',
                'password.required' => 'Please enter a password.',
                'password.string' => 'Password must be a string.'
            ];

            // Validate the request data with custom messages
            $validator =  \Illuminate\Support\Facades\Validator::make($request->all(), $rules, $customMessages);
            
             /** Handler validation errors */
            if ($validator->fails()) {
                $result = json_decode($validator->errors(), true);
                $message = '';
                foreach ($result as $value) {
                    $message = implode(', ', $value);
                    break;
                }
                Log::error(['Error' => $message]);
                return response()->json(['status' => 400, 'message' => $message, 'result' => null], 400);
            }
            /** End Validation handler */

            // Check if there is an existing email address in the database.
            $existingUser = User::where('email', $request->input('email'))->first();            
            if ($existingUser) {
                // Handle the case where the email already exists
                $message = 'Email address is already registered.';
                Log::error(['Error' => $message]);
                return response()->json(['status' => 400, 'message' => $message, 'result' => null], 400);
            }

            /** DB transaction Start */
            DB::beginTransaction();

            // Generate a random email verification token
            $emailVerificationToken = Str::random(15);

            // Create a new user in the database with the provided data
            $user = User::create([
                'first_name' => $request->input('first_name'),
                'last_name' => $request->input('last_name'),
                'email' => $request->input('email'),
                'email_verification_token' => $emailVerificationToken,
                'password' => bcrypt($request->input('password')),
                'is_admin'=> '1'
            ]);

            // Generate the URL with the email verification token
            $verificationUrl = route('verification.verify', ['token' => $emailVerificationToken]);
            // Send the email verification notification
            $user->notify(new \App\Notifications\EmailVerificationNotification($verificationUrl));
    
            DB::commit();
            /** DB transaction end */

            //Create proper response for return to view file
            $responseData = ['status' => 200, 'message' => "Admin Created Successfully", 'result' => null];  
            return response()->json($responseData, 200);

        } catch(Exception $e){
            Log::error($e);
            Log::error([$e->getMessage(), 'error_id' => $error_key]);
            return response()->json(['status' => 500,'message' => 'An error occurred while processing your request.','result' => null], 500);
        }
    }

    // Save customer data with validation
    public function customerData(Request $request){
        $error_key =  Str::random(16);
        Log::info(["AuthController => customerData", "error_id" => $error_key]);

        try{
            // Define validation rules
            $rules = [
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255',
                'password' => 'required|string|min:6|max:255',
            ];

            // Define custom error messages
            $customMessages = [
                'first_name.required' => 'Please enter a first name.',
                'first_name.string' => 'Survey name must be a string.',
                'last_name.required' => 'first enter a last name.',
                'last_name.string' => 'last name must be a string.',
                'email.required' => 'Please enter an email address.',
                'email.string' => 'Email must be a string.',
                'email.email' => 'Please enter a valid email address.',
                'password.required' => 'Please enter a password.',
                'password.string' => 'Password must be a string.'
            ];

            // Validate the request data with custom messages
            $validator =  \Illuminate\Support\Facades\Validator::make($request->all(), $rules, $customMessages);
            
            // Handler validation errors
            if ($validator->fails()) {
                $result = json_decode($validator->errors(), true);
                $message = '';
                foreach ($result as $value) {
                    $message = implode(', ', $value);
                    break;
                }
                Log::error(['Error' => $message]);
                return response()->json(['status' => 400, 'message' => $message, 'result' => null], 400);
            }
            /** End Validation handler */

            // Check if there is an existing email address in the database.
            $existingUser = User::where('email', $request->input('email'))->first();
            if ($existingUser) {
                // Handle the case where the email already exists
                $message = 'Email address is already registered.';
                Log::error(['Error' => $message]);
                return response()->json(['status' => 400, 'message' => $message, 'result' => null], 400);
            }

            /** DB transaction Start */
            DB::beginTransaction();

            // Generate a random email verification token
            $emailVerificationToken = Str::random(15);

            // Create a new admin in the database with the provided data
            $user = User::create([
                'first_name' => $request->input('first_name'),
                'last_name' => $request->input('last_name'),
                'email' => $request->input('email'),
                'email_verification_token' => $emailVerificationToken,
                'password' => bcrypt($request->input('password')),
                'is_admin'=> '0'
            ]);

            // Generate the URL with the email verification token
            $verificationUrl = route('verification.verify', ['token' => $emailVerificationToken]);
            // Send the email verification notification
            $user->notify(new \App\Notifications\EmailVerificationNotification($verificationUrl));
    
            DB::commit();
            /** DB transaction end */

            //Create proper response for return to view file
            $responseData = ['status' => 200, 'message' => "Customer Created Successfully", 'result' => null];  
            return response()->json($responseData, 200);
        }
        catch(Exception $e){
            Log::error($e);
            Log::error([$e->getMessage(), 'error_id' => $error_key]);
            return response()->json(['status' => 500,'message' => 'An error occurred while processing your request.','result' => null], 500);
        }
       

    }

    // Verify user email based on the provided email verification token.
    public function verify(Request $request){
        $error_key =  Str::random(16);
        Log::info(["AuthController => verify", "error_id" => $error_key]);

        // Fetch the email verification token from the request
        $emailVerificationToken = $request->token;
    
        try {
            // Find the user with the provided email verification token
            $userDetails = User::where('email_verification_token', $emailVerificationToken)->first();
    
            if ($userDetails) {    
                // Update the user's 'email_verified_at' field with the current timestamp
                $userDetails->email_verified_at = now();
                $userDetails->save();
    
                // Return a success response
                return response()->json([
                    'status' => 200,
                    'message' => 'Email verified successfully',
                    'result' => null,
                ], 200);    
            }
        } catch (Exception $e) {
            Log::error($e);
            Log::error([$e->getMessage(), 'error_id' => $error_key]);
            return response()->json(['status' => 500,'message' => 'An error occurred while processing your request.','result' => null], 500);
        }
    }

    // Check admin credentials in the database and perform login.
    public function login(Request $request){
        $error_key =  Str::random(16);
        Log::info(["AuthController => login", "error_id" => $error_key]);
        
        try{
            // Define validation rules
            $rules = [
                'email' => 'required|string|email|max:255',
                'password' => 'required|string|min:6|max:255',
            ];

            // Define custom error messages
            $customMessages = [
                'email.required' => 'Please enter an email address.',
                'email.string' => 'Email must be a string.',
                'email.email' => 'Please enter a valid email address.',
                'password.required' => 'Please enter a password.',
                'password.string' => 'Password must be a string.'
            ];

            // Validate the request data with custom messages
            $validator =  \Illuminate\Support\Facades\Validator::make($request->all(), $rules, $customMessages);
        
            // Handler validation errors
            if ($validator->fails()) {
                $result = json_decode($validator->errors(), true);
                $message = '';
                foreach ($result as $value) {
                    $message = implode(', ', $value);
                    break;
                }
                Log::error(['Error' => $message]);
                return response()->json(['status' => 400, 'message' => $message, 'result' => null], 400);
            }
            /** End Validation handler */

            // Check admin credentials in the database 
            $adminData = User::where('email', $request->email)->where('is_admin', '1')->whereNotNull('email_verified_at')->first();

            // Verify the password using Laravel's Hash::check method
            if ($adminData && Hash::check($request->password, $adminData->password)) {   
                // Admin user with valid credentials found         
                return response()->json(['status' => 200,'message' => 'Login Succesfully','data' => $adminData], 200);
            } else {
                // Admin user not found or invalid credentials
                return response()->json(['status' => 404,'message' => 'You are not allowed to login from here','data' => $adminData], 404);
            }
        }
        catch(Exeprtion $e){
            Log::error($e);
            Log::error([$e->getMessage(), 'error_id' => $error_key]);
            return response()->json(['status' => 500,'message' => 'An error occurred while processing your request.','result' => null], 500);
        }
    }
    
}
