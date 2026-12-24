<?php

namespace App\Models;

use App\Core\Database;
use MongoDB;
use Exception;

class CustomHoliday {
    private $collection;

    public function __construct() {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('custom_holidays');
    }

    /**
     * Get all custom holidays as key-value pair [ 'YYYY-MM-DD' => 'Name' ]
     * Can filter by year and month
     */
    public function getHolidays($year = null, $month = null) {
        $filter = [];
        if ($year !== null && $month !== null) {
            $regex = sprintf('^%04d-%02d-', $year, $month);
            $filter = ['date' => new MongoDB\BSON\Regex($regex)];
        } elseif ($year !== null) {
            $regex = sprintf('^%04d-', $year);
            $filter = ['date' => new MongoDB\BSON\Regex($regex)];
        }

        $cursor = $this->collection->find($filter);
        $result = [];
        foreach ($cursor as $doc) {
            $result[$doc['date']] = $doc['name'];
        }
        return $result;
    }

    public function addHoliday($date, $name) {
        // Upsert by date
        $this->collection->updateOne(
            ['date' => $date],
            ['$set' => ['date' => $date, 'name' => $name]],
            ['upsert' => true]
        );
    }

    public function removeHoliday($date) {
        $this->collection->deleteOne(['date' => $date]);
    }
}
