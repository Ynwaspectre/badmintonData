<?php

namespace App\Http\Controllers\API\Admin;


use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Role;
use App\Models\User;


class UserController extends Controller
{
    //
    public function index()
    {
        return 1;
        $users = User::all();
        return UserResource::collection($users);
    }

    public function detail()
    {
        $userInfo = auth()->user()->load('role');;
        return ApiFormatResponse::success('success',compact('userInfo'));
    }
}
