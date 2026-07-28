<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
// use Illuminate\Testing\Fluent\Concerns\Hash;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function dashboard(): View
    {
        $user = Auth::user();
        $patient = Auth::user()->patient;
        return view('patient.dashboard', compact('user', 'patient'));
    }

    public function appointments(): View
    {
        $patient = Auth::user()->patient;
        $appointments = $patient->appointments()->with('doctor.user')
            ->orderBy('appointment_date', 'desc')->get();

        $doctors = Doctor::with('user')->get();
        $departments = Doctor::select('department')->distinct()->pluck('department');
        return view('patient.appointments', compact('appointments', 'doctors', 'departments'));
    }

    // Appointment Booking
    public function appointmentsbook(Request $request)
    {
        $patient = Auth::user()->patient;
        $data = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'symptoms' => ' nullable|string',
            'consultation_type' => 'nullable|string',
        ]);
        $doctor = Doctor::findOrFail($data['doctor_id']);
        $dataString = date('Y-m-d', strtotime($data['appointment_date']));
        $tokenNumber = Appointment::where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $dataString)->count() + 1;

        $appointments = $patient->appointments()->create([
            'doctor_id' => $doctor->id,
            'appointment_date' => $data['appointment_date'],
            'department' => $doctor->department,
            'symptoms' => $data['symptoms'] ?? 'NA',
            'consultation_type' => $data['consultation_type'] ?? 'NA',
            'token_number' => $tokenNumber,
        ]);
        return redirect()->route('patient.appointments')->with(['success' => 'Appointment Booked Successfully with Token Number', 'booked_token' => $appointments->id]);
    }


    // Appointment Cancel


    public function cancelAppointment($id)
    {
        $appointment = Appointment::where('id', $id)
            ->where('patient_id', auth()->user()->patient->id)
            ->firstOrFail();

        // Sirf Pending appointment cancel ho sakti hai
        if ($appointment->status != 'pending') {
            return back()->with('error', 'Completed appointment cannot be cancelled.');
        }

        $appointment->status = 'Cancelled';
        $appointment->save();

        return back()->with('success', 'Appointment cancelled successfully.');
    }


    public function billing(): View
    {
        return view('patient.billing');
    }

    public function records(): View
    {
        $patient  = Auth::user()->patient;
        $timelineRecords = $patient->medicalRecords()
        ->orderBy('record_date', 'desc')->get();

        $activePrescriptions = $patient->prescriptions()->get();
        $labDocuments = $patient->labDocuments()->get();
        return view('patient.records');
    }


    // public function index()
    // {
    //     $patient = auth()->user();

    //     $medicalRecords = $patient->medicalRecords()->latest()->get();

    //     $prescriptions = $patient->prescriptions()->latest()->get();

    //     $labReports = $patient->labReports()->latest()->get();

    //     return view('patient.medical-records', compact(
    //         'medicalRecords',
    //         'prescriptions',
    //         'labReports'
    //     ));
    // }



    public function settings(): View
    {
        return view('patient.settings');
    }

    // Profile

    public function updateProfile(Request $request)
    {
        $user = Auth::User();
        $data = $request->validate([
            'name' => 'required',
            'disease' => 'required',
            'email' => 'required|unique:users,email,' . $user->id,
            'gender' => 'required',
            'age' => 'required',
            'blood_group' => 'required',
            'number' => 'required',
            'address' => 'required',
            'profile' => 'required|',
        ]);
        if ($request->hasFile('profile')) {

            if ($user->patient && $user->patient->profile) {

                $oldImage = public_path($user->patient->profile);

                if (file_exists($oldImage)) {
                    unlink($oldImage);
                }
            }

            $file = $request->file('profile');

            $filename = time() . '.' . $file->getClientOriginalExtension();

            // 👇 Ye line yahan add karni hai
            $file->move(public_path('uploads/profile'), $filename);

            $data['profile'] = 'uploads/profile/' . $filename;
        }
        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);
        $user->patient()->updateOrCreate(
            [
                'user_id' => $user->id,
            ],
            [
                'disease' => $data['disease'],
                'gender' => $data['gender'],
                'age' => $data['age'],
                'blood_group' => $data['blood_group'],
                'number' => $data['number'],
                'address' => $data['address'],
                'profile' => $data['profile']
            ]
        );
        return redirect()->route('patient.settings')->with('success', 'Patient Updated Successfully');
    }

    public function updateSecurity(Request $request)
    {
        $data =  $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|confirmed'
        ]);
        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors([
                'current_password' => 'the provided password does not match old password'
            ]);
        }
        $user->update([
            'password' => Hash::make($data['new_password'])
        ]);

        return redirect()->route('patient.settings')->with('success', 'Password Updated Successfully');
    }
}
