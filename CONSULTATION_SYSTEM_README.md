# Faculty Consultation Management System

## Overview
The Faculty Consultation Management System allows administrators to schedule and manage consultation meetings with teachers based on their evaluation reports. This system helps identify teachers who need performance improvement and facilitates structured discussions about their teaching effectiveness.

## Features

### 1. Faculty Evaluation Overview
- **Dashboard View**: Shows all faculty members with their evaluation statistics
- **Performance Metrics**: Displays average ratings, total evaluations, and performance status
- **Visual Indicators**: Color-coded ratings (red for low, yellow for medium, green for high)
- **Quick Actions**: Direct access to schedule meetings for underperforming teachers

### 2. Detailed Faculty Analysis
- **Individual Faculty View**: Click on any faculty member to see detailed evaluation breakdown
- **Criteria-based Analysis**: Shows performance by evaluation criteria
- **Historical Data**: Displays lowest and highest ratings received
- **Meeting Scheduling**: Direct scheduling from detailed view

### 3. Meeting Management
- **Schedule Meetings**: Create consultation appointments with faculty members
- **Meeting Types**: 
  - Performance Review
  - Improvement Planning
  - General Consultation
- **Status Tracking**: Monitor meeting status (Scheduled, Completed, Cancelled)
- **Notes System**: Add notes and comments for each meeting

### 4. Meeting Overview
- **All Meetings View**: See all scheduled, completed, and cancelled meetings
- **Status Management**: Update meeting status with notes
- **Faculty Information**: View faculty details and meeting reasons
- **Date/Time Tracking**: Organized by meeting date and time

## Database Structure

### Consultation Table
```sql
CREATE TABLE `consultation` (
  `id` int(30) NOT NULL AUTO_INCREMENT,
  `faculty_id` int(30) NOT NULL,
  `admin_id` int(30) NOT NULL,
  `meeting_date` datetime NOT NULL,
  `meeting_type` enum('performance_review','improvement_planning','general_consultation') NOT NULL,
  `reason` text NOT NULL,
  `evaluation_data` text,
  `status` enum('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `notes` text,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
);
```

## Installation

1. **Database Setup**: Run the SQL script in `database/consultation_table.sql`
2. **File Access**: Ensure the new files are accessible:
   - `admin/consultation.php` - Main consultation management
   - `admin/meetings.php` - Meeting overview and management
3. **Navigation**: The system is accessible through the admin sidebar

## Usage

### For Administrators

1. **Access Consultation System**:
   - Navigate to "Faculty Consultation" in the admin sidebar
   - View faculty evaluation overview

2. **Schedule Meetings**:
   - Identify teachers with low ratings (< 3.5/5)
   - Click "Schedule Meeting" button
   - Fill in meeting details (date, time, type, reason)
   - Submit to create the meeting

3. **Manage Meetings**:
   - Go to "Scheduled Meetings" in the sidebar
   - View all meetings with their current status
   - Update status (Complete/Cancel) as needed
   - Add notes for completed meetings

### Meeting Types

- **Performance Review**: For teachers with consistently low ratings
- **Improvement Planning**: To develop action plans for enhancement
- **General Consultation**: For routine check-ins or discussions

## Performance Indicators

### Rating System
- **Excellent** (4.0-5.0): Green badge, no action needed
- **Satisfactory** (3.0-3.9): Yellow badge, monitor performance
- **Needs Improvement** (< 3.0): Red badge, schedule consultation recommended

### Automatic Triggers
- Teachers with average rating < 3.5 automatically show "Schedule Meeting" button
- System highlights low ratings (≤2) and high ratings (≥4) for quick assessment

## Benefits

1. **Proactive Management**: Identify and address performance issues early
2. **Structured Approach**: Formalized consultation process with clear objectives
3. **Documentation**: Track all meetings and outcomes for future reference
4. **Data-Driven**: Base decisions on actual evaluation data
5. **Improved Communication**: Facilitate regular dialogue between admin and faculty

## Technical Notes

- **Responsive Design**: Works on desktop and mobile devices
- **Bootstrap Integration**: Uses Bootstrap 4 for consistent styling
- **Font Awesome Icons**: Visual indicators throughout the interface
- **AJAX Support**: Dynamic updates without page refresh
- **Security**: Prepared statements prevent SQL injection

## Future Enhancements

- Email notifications for scheduled meetings
- Calendar integration
- Meeting outcome tracking
- Performance improvement metrics
- Automated scheduling suggestions
- Meeting templates and agendas 