<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Configuration;
use Illuminate\Http\Request;

class ConfigurationController extends Controller
{
    public function index()
    {
        $configurations = Configuration::all()->pluck('valeur', 'cle');
        return response()->json($configurations);
    }

    public function get($cle)
    {
        $valeur = Configuration::get($cle);
        return response()->json(['cle' => $cle, 'valeur' => $valeur]);
    }

    public function set(Request $request)
    {
        $validated = $request->validate([
            'cle' => 'required|string',
            'valeur' => 'required',
            'type' => 'nullable|in:string,number,boolean,json',
            'description' => 'nullable|string',
        ]);

        $type = $validated['type'] ?? 'string';
        $config = Configuration::set(
            $validated['cle'],
            $validated['valeur'],
            $type,
            $validated['description'] ?? null
        );

        return response()->json($config);
    }

    public function update(Request $request, $cle)
    {
        $validated = $request->validate([
            'valeur' => 'required',
            'type' => 'nullable|in:string,number,boolean,json',
            'description' => 'nullable|string',
        ]);

        $type = $validated['type'] ?? 'string';
        $config = Configuration::where('cle', $cle)->firstOrFail();
        
        $config->valeur = is_array($validated['valeur']) ? json_encode($validated['valeur']) : $validated['valeur'];
        $config->type = $type;
        if (isset($validated['description'])) {
            $config->description = $validated['description'];
        }
        $config->save();

        return response()->json($config);
    }
}
