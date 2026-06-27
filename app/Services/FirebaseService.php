<?php


namespace App\Services;  

use Kreait\Firebase\Factory;

class FirebaseService
{
      
    protected $database;

    public function __construct(){
       $factory =  (new Factory())
                        ->withServiceAccount(config('firebase.credentials'))
                        ->withDatabaseUri(config('firebase.database_url'));


        $this->database = $factory->createDatabase();
    }


    public function syncTodo(string $id, array $data)
    {
        $this->database->getReference("todos/{$id}")->set($data);
    }

    public function deleteTodo(string $id)
    {
        $this->database->getReference("todos/{$id}")->remove();
    }

}