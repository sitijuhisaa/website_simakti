<?php

namespace App\Http\Controllers;

use App\Models\DocumentTemplate;
use App\Models\TemplateStatus;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TemplateController extends Controller
{
    public function getSuggestions(Request $request)
    {
        try {
            $documentName = $request->get('document_name', '');
            $standarId = $request->get('standar_id');
            
            if (!$documentName || !$standarId) {
                return response()->json(['suggestions' => []]);
            }
            
            // Get templates untuk standar ini
            $templates = DocumentTemplate::where('standar_id', $standarId)
                                       ->where('is_active', true)
                                       ->get();
            
            $suggestions = [];
            foreach ($templates as $template) {
                $similarity = $this->calculateSimilarity($documentName, $template->name);
                
                if ($similarity > 0.5) {
                    $suggestions[] = [
                        'template_id' => $template->id,
                        'template_name' => $template->name,
                        'similarity' => $similarity,
                        'is_uploaded' => $this->isTemplateUploaded($template->id, $standarId)
                    ];
                }
            }
            
            // Sort by similarity (highest first)
            usort($suggestions, function($a, $b) {
                return $b['similarity'] <=> $a['similarity'];
            });
            
            return response()->json([
                'suggestions' => array_slice($suggestions, 0, 3) // Max 3 suggestions
            ]);
            
        } catch (\Exception $e) {
            Log::error('Template suggestions error: ' . $e->getMessage());
            return response()->json(['suggestions' => []], 500);
        }
    }
    
    public function linkDocument(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:document_templates,id',
            'document_id' => 'required|exists:documents,id',
            'standar_id' => 'required'
        ]);
        
        try {
            DB::beginTransaction();
            
            // Check if template sudah linked
            $existingStatus = TemplateStatus::where('template_id', $request->template_id)
                                          ->where('standar_id', $request->standar_id)
                                          ->first();
            
            if ($existingStatus && $existingStatus->status === 'checked') {
                return response()->json([
                    'success' => false,
                    'message' => 'Template sudah memiliki dokumen terkait'
                ]);
            }
            
            // Get document info
            $document = Document::findOrFail($request->document_id);
            
            // Create or update template status
            TemplateStatus::updateOrCreate(
                [
                    'template_id' => $request->template_id,
                    'standar_id' => $request->standar_id,
                ],
                [
                    'status' => 'checked',
                    'document_id' => $request->document_id,
                    'uploaded_by' => $document->uploaded_by,
                    'uploaded_at' => $document->uploaded_at,
                    'matched_automatically' => false,
                    'notes' => 'Linked manually via interface'
                ]
            );
            
            DB::commit();
            
            Log::info("Document {$request->document_id} linked to template {$request->template_id}");
            
            return response()->json([
                'success' => true,
                'message' => 'Dokumen berhasil dikaitkan dengan template'
            ]);
            
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Link document error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengaitkan dokumen: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function unlinkDocument(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:document_templates,id',
            'standar_id' => 'required'
        ]);
        
        try {
            $templateStatus = TemplateStatus::where('template_id', $request->template_id)
                                          ->where('standar_id', $request->standar_id)
                                          ->first();
            
            if ($templateStatus) {
                $documentId = $templateStatus->document_id;
                $templateStatus->delete();
                
                Log::info("Document {$documentId} unlinked from template {$request->template_id}");
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Template berhasil di-unlink dari dokumen'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Unlink document error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal meng-unlink template: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function getAvailableDocuments(Request $request)
    {
        try {
            $standarId = $request->get('standar_id');
            
            if (!$standarId) {
                return response()->json(['documents' => []]);
            }
            
            // Get documents yang belum linked ke template apapun
            $documents = Document::whereHas('documentTemplate', function($query) use ($standarId) {
                                $query->where('standar_id', $standarId);
                            })
                            ->whereDoesntHave('templateStatus')
                            ->with(['documentTemplate', 'uploader'])
                            ->orderBy('uploaded_at', 'desc')
                            ->get();
            
            $documentList = $documents->map(function($doc) {
                return [
                    'id' => $doc->id,
                    'name' => $doc->display_name,
                    'file_name' => $doc->file_name,
                    'uploaded_at' => $doc->formatted_uploaded_at,
                    'uploader_name' => $doc->uploader_name,
                    'template_name' => $doc->documentTemplate ? $doc->documentTemplate->name : null
                ];
            });
            
            return response()->json([
                'documents' => $documentList
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get available documents error: ' . $e->getMessage());
            return response()->json(['documents' => []], 500);
        }
    }
    
    private function calculateSimilarity($str1, $str2)
    {
        $str1 = strtolower(trim($str1));
        $str2 = strtolower(trim($str2));
        
        if (empty($str1) || empty($str2)) {
            return 0;
        }
        
        // Use Levenshtein distance for similarity
        $distance = levenshtein($str1, $str2);
        $maxLength = max(strlen($str1), strlen($str2));
        
        if ($maxLength === 0) return 1.0;
        
        return 1 - ($distance / $maxLength);
    }
    
    private function isTemplateUploaded($templateId, $standarId)
    {
        return TemplateStatus::where('template_id', $templateId)
                           ->where('standar_id', $standarId)
                           ->where('status', 'checked')
                           ->exists();
    }
    
    public function getTemplateStatistics(Request $request)
    {
        try {
            $standarId = $request->get('standar_id');
            
            if (!$standarId) {
                return response()->json(['statistics' => null]);
            }
            
            $totalTemplates = DocumentTemplate::where('standar_id', $standarId)
                                            ->where('is_active', true)
                                            ->count();
            
            $uploadedTemplates = TemplateStatus::where('standar_id', $standarId)
                                             ->where('status', 'checked')
                                             ->count();
            
            $autoMatchedTemplates = TemplateStatus::where('standar_id', $standarId)
                                                ->where('status', 'checked')
                                                ->where('matched_automatically', true)
                                                ->count();
            
            $percentage = $totalTemplates > 0 ? round(($uploadedTemplates / $totalTemplates) * 100) : 0;
            
            return response()->json([
                'statistics' => [
                    'total' => $totalTemplates,
                    'uploaded' => $uploadedTemplates,
                    'auto_matched' => $autoMatchedTemplates,
                    'percentage' => $percentage,
                    'remaining' => $totalTemplates - $uploadedTemplates
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get template statistics error: ' . $e->getMessage());
            return response()->json(['statistics' => null], 500);
        }
    }
    
    public function getAutoMatchSuggestions(Request $request)
    {
        try {
            $standarId = $request->get('standar_id');
            
            if (!$standarId) {
                return response()->json(['suggestions' => []]);
            }
            
            // Get unlinked templates
            $templates = DocumentTemplate::where('standar_id', $standarId)
                                       ->where('is_active', true)
                                       ->whereDoesntHave('templateStatuses', function($query) use ($standarId) {
                                           $query->where('standar_id', $standarId)
                                                 ->where('status', 'checked');
                                       })
                                       ->get();
            
            // Get unlinked documents
            $documents = Document::whereHas('documentTemplate', function($query) use ($standarId) {
                                $query->where('standar_id', $standarId);
                            })
                            ->whereDoesntHave('templateStatus')
                            ->get();
            
            $suggestions = [];
            
            foreach ($templates as $template) {
                foreach ($documents as $document) {
                    $similarity = $this->calculateSimilarity($template->name, $document->display_name);
                    
                    if ($similarity > 0.6) {
                        $suggestions[] = [
                            'template_id' => $template->id,
                            'template_name' => $template->name,
                            'document_id' => $document->id,
                            'document_name' => $document->display_name,
                            'similarity' => $similarity,
                            'confidence' => $this->getConfidenceLevel($similarity)
                        ];
                    }
                }
            }
            
            // Sort by similarity
            usort($suggestions, function($a, $b) {
                return $b['similarity'] <=> $a['similarity'];
            });
            
            return response()->json([
                'suggestions' => array_slice($suggestions, 0, 10) 
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get auto-match suggestions error: ' . $e->getMessage());
            return response()->json(['suggestions' => []], 500);
        }
    }
    
    private function getConfidenceLevel($similarity)
    {
        if ($similarity >= 0.9) return 'Very High';
        if ($similarity >= 0.8) return 'High';
        if ($similarity >= 0.7) return 'Medium';
        return 'Low';
    }
}