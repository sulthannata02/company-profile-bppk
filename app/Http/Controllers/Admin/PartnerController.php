<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PartnerController extends Controller
{
    public function index()
    {
        $partners = Partner::orderBy('sort_order')->get();

        return view('admin.partner.index', compact('partners'));
    }

    public function show(Partner $partner)
    {
        return response()->json($partner);
    }

    public function downloadDocument(Partner $partner)
    {
        abort_unless($partner->cooperation_document, 404);

        $path = storage_path('app/partner-documents/' . basename($partner->cooperation_document));
        abort_unless(File::exists($path), 404);

        return response()->download($path);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:255',
            'logo'       => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'cooperation_document' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'website'    => 'nullable|url',
            'address'    => 'required|string',
            'sort_order' => 'nullable|integer',
            'is_active'  => 'nullable|boolean',
        ]);

        $logoName = null;

        if ($request->hasFile('logo')) {
            $logoName = time() . '.' . $request->logo->extension();

            $request->logo->move(
                public_path('partner'),
                $logoName
            );
        }

        $documentName = $this->storeDocument($request);

        Partner::create([
            'name'       => $request->name,
            'logo'       => $logoName,
            'cooperation_document' => $documentName,
            'website'    => $request->website,
            'address'    => $request->address,
            'sort_order' => $request->sort_order ?? 0,
            'is_active'  => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.partner.index')
            ->with('success', 'Partner berhasil ditambahkan');
    }

    public function update(Request $request, Partner $partner)
    {
        $request->validate([
            'name'       => 'required|string|max:255',
            'logo'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'cooperation_document' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'website'    => 'nullable|url',
            'address'    => 'required|string',
            'sort_order' => 'nullable|integer',
            'is_active'  => 'nullable|boolean',
        ]);

        $logoName = $partner->logo;
        $documentName = $partner->cooperation_document;

        if ($request->hasFile('logo')) {

            $oldLogo = public_path('partner/' . $partner->logo);

            if (File::exists($oldLogo)) {
                File::delete($oldLogo);
            }

            $logoName = time() . '.' . $request->logo->extension();

            $request->logo->move(
                public_path('partner'),
                $logoName
            );
        }

        if ($request->hasFile('cooperation_document')) {
            $documentName = $this->storeDocument($request);
            $this->deleteDocument($partner->cooperation_document);
        }

        $partner->update([
            'name'       => $request->name,
            'logo'       => $logoName,
            'cooperation_document' => $documentName,
            'website'    => $request->website,
            'address'    => $request->address,
            'sort_order' => $request->sort_order ?? 0,
            'is_active'  => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.partner.index')
            ->with('success', 'Partner berhasil diperbarui');
    }

    public function destroy(Partner $partner)
    {
        $logoPath = public_path('partner/' . $partner->logo);

        if (File::exists($logoPath)) {
            File::delete($logoPath);
        }

        $this->deleteDocument($partner->cooperation_document);

        $partner->delete();

        return redirect()
            ->route('admin.partner.index')
            ->with('success', 'Partner berhasil dihapus');
    }

    private function storeDocument(Request $request): ?string
    {
        if (!$request->hasFile('cooperation_document')) {
            return null;
        }

        $file = $request->file('cooperation_document');
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $directory = storage_path('app/partner-documents');

        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $file->move($directory, $filename);

        return $filename;
    }

    private function deleteDocument(?string $filename): void
    {
        if ($filename) {
            $path = storage_path('app/partner-documents/' . basename($filename));
            if (File::exists($path)) {
                File::delete($path);
            }
        }
    }
}
