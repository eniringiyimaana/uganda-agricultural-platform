<?php
namespace App\Models;

class WeatherLocationModel extends BaseModel
{
    protected string $table = 'weather_locations';
    protected array $fillable = ['name', 'district', 'region', 'country', 'latitude', 'longitude', 'timezone', 'is_active'];
    
    public function getActive(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM weather_locations WHERE is_active = TRUE ORDER BY district, name"
        );
    }
    
    public function findByDistrict(string $district): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM weather_locations WHERE district = ? AND is_active = TRUE LIMIT 1",
            [$district]
        );
    }
}

class WeatherForecastModel extends BaseModel
{
    protected string $table = 'weather_forecasts';
    protected array $fillable = [
        'location_id', 'forecast_date', 'forecast_type', 'temperature_min', 'temperature_max',
        'temperature_avg', 'humidity', 'precipitation_chance', 'precipitation_amount',
        'wind_speed', 'wind_direction', 'uv_index', 'visibility', 'condition_code',
        'condition_text', 'sunrise', 'sunset', 'advisory', 'data_source'
    ];
    
    public function getForecast(int $locationId, string $type = 'daily', int $days = 7): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM weather_forecasts 
             WHERE location_id = ? AND forecast_type = ? AND forecast_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
             ORDER BY forecast_date",
            [$locationId, $type, $days]
        );
    }
    
    public function getCurrent(int $locationId): ?array
    {
        return $this->db->fetchOne(
            "SELECT wf.*, wl.name as location_name, wl.district, wl.region
             FROM weather_forecasts wf
             JOIN weather_locations wl ON wf.location_id = wl.id
             WHERE wf.location_id = ? AND wf.forecast_date = CURDATE() AND wf.forecast_type = 'daily'
             LIMIT 1",
            [$locationId]
        );
    }
    
    public function getAllCurrent(): array
    {
        return $this->db->fetchAll(
            "SELECT wf.*, wl.name as location_name, wl.district, wl.region
             FROM weather_forecasts wf
             JOIN weather_locations wl ON wf.location_id = wl.id
             WHERE wf.forecast_date = CURDATE() AND wf.forecast_type = 'daily'
             ORDER BY wl.district"
        );
    }
}

class WeatherAlertModel extends BaseModel
{
    protected string $table = 'weather_alerts';
    protected array $fillable = [
        'location_id', 'alert_type', 'severity', 'title', 'description', 'advisory',
        'effective_from', 'effective_until', 'is_active', 'notified_via', 'created_by'
    ];
    
    public function getActiveAlerts(?int $locationId = null): array
    {
        $sql = "SELECT wa.*, wl.name as location_name, wl.district, wl.region
                FROM weather_alerts wa
                JOIN weather_locations wl ON wa.location_id = wl.id
                WHERE wa.is_active = TRUE 
                AND wa.effective_from <= NOW() 
                AND (wa.effective_until IS NULL OR wa.effective_until >= NOW())";
        $params = [];
        
        if ($locationId) {
            $sql .= " AND wa.location_id = ?";
            $params[] = $locationId;
        }
        
        $sql .= " ORDER BY FIELD(wa.severity, 'critical', 'extreme', 'high', 'moderate', 'low'), wa.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getByDistrict(string $district): array
    {
        return $this->db->fetchAll(
            "SELECT wa.*, wl.name as location_name
             FROM weather_alerts wa
             JOIN weather_locations wl ON wa.location_id = wl.id
             WHERE wl.district = ? AND wa.is_active = TRUE
             AND wa.effective_from <= NOW()
             AND (wa.effective_until IS NULL OR wa.effective_until >= NOW())
             ORDER BY wa.created_at DESC",
            [$district]
        );
    }
}