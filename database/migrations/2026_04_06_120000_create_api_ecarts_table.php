<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateApiEcartsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('api_ecarts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('id_cities')->nullable();
            $table->string('name_cities')->nullable();
            $table->unsignedInteger('id_api')->nullable();
            $table->string('name_api')->nullable();
            $table->string('source', 20);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('api_ecarts');
    }
}
