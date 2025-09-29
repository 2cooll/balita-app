<?php

namespace App\Http\Controllers;

use App\Models\Balita;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class BalitaController extends Controller
{
    // Tampilkan halaman welcome
    public function index()
    {
        return view('welcome');
    }

    // Tampilkan semua data balita dengan paginasi dan filter
    public function data(Request $request)
    {
        $query = Balita::query();

        if ($request->filled('kec')) {
            $query->where('kec', $request->input('kec'));
        }
        if ($request->filled('puskesmas')) {
            $query->where('puskesmas', $request->input('puskesmas'));
        }
        if ($request->filled('desa_kel')) {
            $query->where('desa_kel', $request->input('desa_kel'));
        }

        $balitas = $query->orderBy('nama_balita', 'asc')->paginate(30)->appends($request->query());

        return view('balitas.index', compact('balitas'));
    }

    // Tampilkan form untuk menambah data baru
    public function create()
    {
        return view('balitas.create');
    }

    // Simpan data baru ke database
    public function store(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'tgl_lahir' => 'required|date',
                'jenis_kelamin' => 'required|string',
                'nomor_kk' => 'nullable|string',
                'nik_balita' => 'required|string|unique:balita,nik_balita',
                'nama_balita' => 'required|string',
                'nama_ortu' => 'required|string',
                'nik_ortu' => 'nullable|string',
                'hp_ortu' => 'nullable|string',
                'rt' => 'nullable|string',
                'rw' => 'nullable|string',
                'provinsi' => 'required|string',
                'kab_kota' => 'required|string',
                'kec' => 'required|string',
                'puskesmas' => 'required|string',
                'desa_kel' => 'required|string',
                'posyandu' => 'required|string',
            ]);
            
            // Konversi nama ke huruf kapital sebelum disimpan
            $validatedData['nama_balita'] = strtoupper($validatedData['nama_balita']);
            $validatedData['nama_ortu'] = strtoupper($validatedData['nama_ortu']);
            
            Balita::create($validatedData);

            return redirect()->route('balitas.search')->with('success', 'Data balita berhasil ditambahkan!');

        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menambahkan data balita. ' . $e->getMessage())->withInput();
        }
    }
    
    // Tampilkan detail data balita
    public function show(Balita $balita)
    {
        return view('balitas.show', compact('balita'));
    }

    // Tampilkan form untuk mengedit data balita
    public function edit(Balita $balita)
    {
        return view('balitas.edit', compact('balita'));
    }

    // Update data balita di database
    public function update(Request $request, Balita $balita)
    {
        try {
            $validatedData = $request->validate([
                'tgl_lahir' => 'required|date',
                'jenis_kelamin' => 'required|string',
                'nomor_kk' => 'nullable|string',
                'nama_balita' => 'required|string',
                'nama_ortu' => 'required|string',
                'nik_ortu' => 'nullable|string',
                'hp_ortu' => 'nullable|string',
                'rt' => 'nullable|string',
                'rw' => 'nullable|string',
                'provinsi' => 'required|string',
                'kab_kota' => 'required|string',
                'kec' => 'required|string',
                'puskesmas' => 'required|string',
                'desa_kel' => 'required|string',
                'posyandu' => 'required|string',
            ]);

            // Konversi nama ke huruf kapital sebelum disimpan
            $validatedData['nama_balita'] = strtoupper($validatedData['nama_balita']);
            $validatedData['nama_ortu'] = strtoupper($validatedData['nama_ortu']);

            $balita->update($validatedData);
        
            if ($request->input('from') == 'search') {
                return redirect()->route('balitas.search', ['nik_balita' => $balita->nik_balita])
                                 ->with('success', 'Data balita berhasil diperbarui!');
            }

            $redirectParams = ['scroll_to' => $balita->nik_balita];
            if ($request->filled('page')) {
                $redirectParams['page'] = $request->input('page');
            }

            return redirect()->route('balitas.index', $redirectParams)->with('success', 'Data balita berhasil diperbarui!');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memperbarui data balita. ' . $e->getMessage())->withInput();
        }
    }

    // Hapus data balita dari database
    public function destroy(Balita $balita, Request $request)
    {
        $balita->delete();
        return back()->with('success', 'Data balita berhasil dihapus!');
    }

    // Tampilkan halaman status usia balita
    public function status(Request $request)
    {
        $query = Balita::query();
    
        if ($request->filled('kec')) {
            $query->where('kec', $request->input('kec'));
        }
        if ($request->filled('puskesmas')) {
            $query->where('puskesmas', $request->input('puskesmas'));
        }
        if ($request->filled('desa_kel')) {
            $query->where('desa_kel', $request->input('desa_kel'));
        }
        
        $balitas = $query->get();
    
        $aman = $balitas->filter(function ($balita) {
            return Carbon::parse($balita->tgl_lahir)->diffInMonths(Carbon::now()) < 58;
        });
        
        $mendekati = $balitas->filter(function ($balita) {
            $totalMonths = Carbon::parse($balita->tgl_lahir)->diffInMonths(Carbon::now());
            return $totalMonths >= 58 && $totalMonths < 60;
        });

        $lewat = $balitas->filter(function ($balita) {
            return Carbon::parse($balita->tgl_lahir)->diffInMonths(Carbon::now()) >= 60;
        });
    
        return view('balitas.status', compact('aman', 'mendekati', 'lewat'));
    }
    
    // Metode baru untuk menampilkan data berdasarkan status
    public function showStatusData(Request $request, $status)
    {
        $query = Balita::query();

        if ($request->filled('kec')) {
            $query->where('kec', $request->input('kec'));
        }
        if ($request->filled('puskesmas')) {
            $query->where('puskesmas', $request->input('puskesmas'));
        }
        if ($request->filled('desa_kel')) {
            $query->where('desa_kel', $request->input('desa_kel'));
        }

        $balitas = $query->get();
        $filteredBalitas = collect();
        $title = '';
        $today = Carbon::now();

        if ($status == 'aman') {
            $filteredBalitas = $balitas->filter(function ($balita) use ($today) {
                return Carbon::parse($balita->tgl_lahir)->diffInMonths($today) < 58;
            });
            $title = 'Bayi Sehat (Aman)';
        } elseif ($status == 'mendekati') {
            $filteredBalitas = $balitas->filter(function ($balita) use ($today) {
                $totalMonths = Carbon::parse($balita->tgl_lahir)->diffInMonths($today);
                return $totalMonths >= 58 && $totalMonths < 60;
            });
            $title = 'Bayi Hampir Batas';
        } elseif ($status == 'lewat') {
            $filteredBalitas = $balitas->filter(function ($balita) use ($today) {
                return Carbon::parse($balita->tgl_lahir)->diffInMonths($today) >= 60;
            });
            $title = 'Bayi Lewat Batas Umur';
        }
        
        return view('balitas.status_list', compact('filteredBalitas', 'title'));
    }

    // Cari balita berdasarkan NIK
    public function search(Request $request)
    {
        $nik = $request->input('nik_balita');
        $balita = null;

        if ($nik) {
            $balita = Balita::where('nik_balita', $nik)->first();
        }

        return view('balitas.search', compact('balita'));
    }
}