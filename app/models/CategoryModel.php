<?php

namespace app\models;

class CategoryModel extends BaseModel
{
    protected string $table = 'categories';
    protected array $fillable = ['name', 'description'];
    protected bool $usesSoftDeletes = true;
}
