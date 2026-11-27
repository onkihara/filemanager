<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\File;
use App\Models\Fileinstance;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Exceptions\FileinstanceException;
use Illuminate\Pagination\LengthAwarePaginator;

class FilesController extends Controller
{
    /**
     * Display File Listing and Menu
     */
    public function index(Request $request) : View
    {
        // restore request params from login
        if ($request->session()->has('request')) { 
            foreach($request->session()->get('request') as $name => $param) {
                $request->request->add([$name => $param]);
            }
            $request->session()->forget('request');
        }

        // save optional request->parameters in session for further use
        if ( ! $request->has('view')) {
            foreach (File::$sessionable as $parname) {
                if ($request->has($parname)) {
                    $request->session()->put($parname,$request->input($parname));
                } else {
                    $request->session()->forget($parname);
                }
            }
        }

        $scopedata = [
            'scope' => $scope = $request->scope ?? $request->session()->get('scope') ?? '',
            'description' => __('filemanager.scopes.'.last(explode('.',$scope)))
        ];

        // return main view
        return view('index')
            ->with(['files' => $this->getFiles($request), 'scopedata' => $scopedata, 'view' => $request->view, 'context' => $request->context, 'filetype' => $request->type]);
    }

    /**
     * Get the Files for the user in Question
     */
    public function getFiles(Request $request) : LengthAwarePaginator
    {
        // set auth-user
        $user_id = session('userdata')['ID'];

        // basic query
        $query = (new File)->where('UserID',$user_id)->where('Visibility','auth');

        // @todo: Filtering via Filter Objects

        // type-filter
        $types = $this->getFileType($request->type ?? $request->session()->get('type') ?? '');
        if ($types[0] < 255) {
            $query = $query->where(function($q) use ($types) {
                foreach($types as $type) {
                    $q->orWhere('Type',$type);
                }
            });
        }

        // scope-filter
        $scope = $request->scope ?? $request->session()->get('scope') ?? '';
        if ( ! empty($scope) && $request->view !== 'all') {
            $query = $query->where('Scope',$scope);
        }

        // retrieve DB-infos
        return $query->latest('CreationDate')->paginate(config('filemanager.numberperpage'));
    }


    /**
     * Delivers a file:
     *          - image
     *          - thumbnail
     *          - download
     */
    public function getFile(int|string $id, Request $request, File $file)
    {
        // get the file entry by uuid (or id)
        $file = File::byId($id);

        // @TODO: Accesscontrol!

        // thumbnail
        if ($request->is('*thumbnail*')) {
            return Image::make(
                Storage::disk($file->getThumbdisk())->get($file->getThumbpath())
            )->response();
        }

        // image
        if ($request->is('*image*')) {
            try {
                $resp = Image::make(
                    Storage::disk($file->getFiledisk())->get($file->getFilepath())
                )->response();
            } catch (\Exception $e) {
                $resp = response()->file(Storage::disk($file->getFiledisk())->path($file->getFilepath()),[
                    'Content-Type' => $file->MimeType,
                    'Content-Disposition' => 'inline; filename="'.$file->Original.'"'
                ]);
            } finally {
                return $resp;
            }
        }

        // media (mit "streaming")
        if ($request->is('*media*')) {
            return $file->streamMedia();
        }

        // download als default (streaming for large downloads)
        if ($request->is('*download*')) {
            return $file->download();    
        }

    }

    /**
     * Upload-Management for the Filemanager
     */
    public function upload(Request $request) : Response|JsonResponse
    {
        // validation
        $validator = Validator::make($request->all(), [
            'file' => 'required',
        ]);

        // detect error
        if ($validator->fails()) {
            return response($validator->errors()->first('file'),415);
        }

        // get an UploadedFile-Object
        $file = $request->file('file');

        // check upload
        if ( ! $file->isValid() ) {
            return response(trans('filemanager.upload.uploaderror'),415);  
        }

        // move File to users folder and add to DB
        if ( ! $filemodel = (new File)->addFile($file, $request) ) {
            return response(trans('filemanager.upload.workerror'),500);
        }

        return response()->json([
            'id' => $filemodel->ID,
            'uuid' => $filemodel->UUID,
            'success' => trans('filemanager.upload.success')]);
    }

    /**
     * Delete a File
     */
    public function delete(Request $request) : JsonResponse
    {
        // file finden
        $file = File::byId($request->id);

        // permissions ok?
        if (Gate::denies('delete-file',$file)) {
            //return response()->json(['error' => trans('filemanager.delete.deniederror'), 'file' => $file]);
        }

        // Are you sure?
        if ( ! $request->ays) {
            return response()->json(['html' => trans('filemanager.delete.deleteays'), 'file' => $file]);
        }

        // yes we delete (with all dependencies)
        if ($file->delete()) {
            return response()->json(['success' => trans('filemanager.delete.deletesuccess'), 'file' => $file, 'reload' => true]);
        }

        // error
        return response()->json(['error' => trans('filemanager.delete.deleteerror'), 'file' => $file]);
    }


    /**
     * Gets the Filetype from Tinymce-Filetypes (image, media, file)
     *
     * @return array of filetypes (e.g. [1] for viewable, [2,4] for mediable, [255] for all)
     */
    private function getFileType(string $mcetype) : array
    {
       $typefunc = function($typename)
        {
            foreach (config('filemanager.filetypes') as $type => $meta) {
                if (key($meta) == $typename) {
                    return $type;
                }
            }
        };

        if ($mcetype == 'image') {
            return [$typefunc('viewable'), $typefunc('convertible')];
        }

        if ($mcetype == 'media') {
            return [$typefunc('audible'), $typefunc('videable')];
        }

        //if ($mcetype == 'file') {
            return [$typefunc('all')];
        //}

     }

     /**
      * API: get fileinstaces for a given file
      */
    public function getFileinstances(File $file) : Collection
    {
        // return fresh relationship
        $file->unsetRelation('fileinstances');
        return $file->fileinstances;
    }

     /**
      * API: put a fileinstance
      * Fileinstances with same Unique set and same Scope and Target will be replaced
      */
    public function putFileinstance(Request $request) : JsonResponse
    {
        $request->validate([
            'UserID' => 'required|numeric',
            'FileID' => 'required',
            'Scope' => 'required|string'
        ]);


        // get real file id if uuid given
        $file = File::byId($request->input('FileID'));

        // testing uniqness in Scope and Target
        if ( $request->input('Unique') == 1) {
            $fileinstance = Fileinstance::where('Scope', $request->input('Scope'))
                ->where('Target', $request->input('Target'))->first();
        }

        if ( ! isset($fileinstance)) {
            $fileinstance = new Fileinstance;
        }

        $fileinstance->fill([
            'UserID' => $request->input('UserID'),
            'FileID' => $file->ID,
            'Unique' => $request->input('Unique') ?? 0,
            'Scope' => $request->input('Scope'),
            'Target' => $request->input('Target') ?? '',
            'Link' => $request->input('Link') ?? '',
            'CreationDate' => Carbon::now()
        ])->save();

        return response()->json($fileinstance,201);
    }


     /**
      * API: delete a fileinstance
      */
    public function deleteFileinstance(Fileinstance $fileinstance) : JsonResponse
    {
        if ( ! $fileinstance->delete()) {
            throw new FileinstanceException(__('Der Eintrag kann nicht gelöscht werden!'));
        }

        return response()->json(['success' => true, 'message' => 'deleted'],200);
    }


     /**
      * API: delete a fileinstance by Parameters
      */
    public function deleteFileinstanceByParams(Request $request, Fileinstance $fileinstance) : JsonResponse
    {
        $input = $request->all();
        $params = ['UserID','FileID','Scope','Target'];

        // check for uuid
        if ( ! empty($input['FileID']) && $file = File::byId($input['FileID'])) {
            $input['FileID'] = $file->ID;
        }

        $hasParams = false;
        foreach($params as $param) {
            if (! empty($input[$param])) {
                $hasParams = true;
                break;
            }
        }

        if( ! $hasParams) {
            throw new FileinstanceException(__('Erforderliche Parameter fehlen!'));
        }

        foreach($params as $param) {
            if ($request->has($param) && ! empty($input[$param])) {
                $fileinstance = $fileinstance->where($param,$input[$param]);
            }
        }    

        // delete
        $count = $fileinstance->get()->count();
        if ($count >= 1) {
            $fileinstance->delete();
        }
        
        return response()->json(['success' => true, 'message' => 'deleted', 'count' => $count],200);
    }


    public function fileData(int|string $id) : array
    { 
        $file = File::byId($id);
        return $file->getAttributes();
    }


}
