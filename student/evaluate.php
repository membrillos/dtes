<?php 
function ordinal_suffix($num){
    $num = $num % 100; // protect against large numbers
    if($num < 11 || $num > 13){
         switch($num % 10){
            case 1: return $num.'st';
            case 2: return $num.'nd';
            case 3: return $num.'rd';
        }
    }
    return $num.'th';
}

// First, get the student's class/department information
$student_class_query = $conn->query("SELECT cl.*, CONCAT(cl.curriculum,' ',cl.level,'-',cl.section) as class_name 
                                     FROM class_list cl 
                                     WHERE cl.id = {$_SESSION['login_class_id']}");
$student_class = $student_class_query->fetch_assoc();
$student_department = $student_class['class_name']; // This gives us like "BSIS 1-A"

// Extract just the curriculum (BSIS) for matching
$student_curriculum = explode(' ', $student_department)[0];

// EXTRACT YEAR LEVEL - THIS WAS MISSING!
$student_year_level = explode('-', $student_department)[0]; // Gets "BSIS 1" from "BSIS 1-A"
$student_year_level = explode(' ', $student_year_level)[1]; // Gets "1" from "BSIS 1"

// Get teachers and subjects filtered by student's department - USING teachers TABLE
$restriction = $conn->query("SELECT DISTINCT 
                            t.id as fid, 
                            t.first_name, 
                            t.last_name, 
                            s.id as sid, 
                            s.code, 
                            s.subject, 
                            CONCAT(t.first_name,' ',t.last_name) as faculty,
                            COALESCE(r.id, 0) as restriction_id,
                            t.department,
                            t.subjects as teacher_subjects
                            FROM teachers t 
                            INNER JOIN subject_list s ON FIND_IN_SET(s.subject, REPLACE(t.subjects, ', ', ',')) > 0
                            LEFT JOIN restriction_list r ON r.faculty_id = t.id 
                                AND r.subject_id = s.id 
                                AND r.academic_id = {$_SESSION['academic']['id']} 
                                AND r.class_id = {$_SESSION['login_class_id']}
                            WHERE t.status = 'Active' 
                            AND s.id > 0
                            AND (
                                -- Exact department match (e.g., 'BSIS 4-A')
                                t.department = '{$student_department}'
                                
                                -- OR department contains both curriculum and year level (e.g., 'BSIS 4')
                                OR (t.department LIKE '%{$student_curriculum}%' AND t.department LIKE '%{$student_year_level}%')
                                
                                -- OR manually assigned teachers
                                OR r.id > 0
                            )
                            ORDER BY t.last_name, t.first_name, s.subject");

// Get list of teachers already evaluated by this student
$evaluated_teachers = array();
$evaluated_query = $conn->query("SELECT DISTINCT faculty_id, subject_id, restriction_id 
                                 FROM evaluation_list 
                                 WHERE student_id = {$_SESSION['login_id']} 
                                 AND academic_id = {$_SESSION['academic']['id']}");
while($eval = $evaluated_query->fetch_assoc()){
    $evaluated_teachers[] = $eval['faculty_id'] . '_' . $eval['subject_id'];
}

// Define comprehensive bad words list (English only)
$bad_words = array(
    // Profanity and swear words
    'fuck', 'fucking', 'fucker', 'motherfucker', 'bullshit', 'shit', 'crap', 'piss',
    'ass', 'asshole', 'bastard', 'bitch', 'dick', 'pussy', 'slut', 'whore', 'cunt',
    'retard', 'retarded', 'damn', 'damnit', 'hell', 'jerk', 'moron', 'idiot', 'stupid',
    'dumb', 'screw you', 'screw off', 'screw this', 'piece of shit', 'go to hell',
    'bloody hell', 'son of a bitch', 'shithead', 'dipshit', 'douche', 'douchebag',
    'jackass', 'prick', 'twat', 'bollocks', 'bugger', 'arse', 'crappy', 'freaking',
    'fricking', 'friggin', 'fml', 'wtf', 'damned', 'pissed', 'pissed off',

    // Harsh insults and offensive terms
    'loser', 'worthless', 'useless', 'terrible', 'awful', 'disgusting', 'pathetic',
    'horrible', 'rubbish', 'garbage', 'trash', 'hopeless', 'ridiculous', 'stupidest',
    'dumbest', 'worst', 'hated', 'dislike', 'hate', 'annoying', 'gross', 'cringy',
    'awful person', 'horrid', 'sickening', 'disgusted', 'filthy', 'nasty', 'vile',
    'toxic', 'evil', 'monster', 'psycho', 'crazy', 'lunatic', 'idiotic', 'moronic',
    'ugliest', 'dumbfuck', 'piece of trash', 'no good', 'trash human', 'worst ever',

    // Personal attacks and character insults
    'ugly', 'fat', 'lazy', 'arrogant', 'rude', 'ignorant', 'incompetent',
    'unprofessional', 'clueless', 'hopeless', 'annoying teacher', 'terrible teacher',
    'awful teacher', 'bad teacher', 'worst teacher', 'fake teacher', 'boring teacher',
    'mean teacher', 'useless teacher', 'unqualified teacher', 'no good teacher',
    'disrespectful', 'stupid teacher', 'nonsense teacher', 'trash teacher', 'idiot teacher',

    // Strong negative expressions and phrases
    'sucks', 'sucking', 'sucked', 'hate you', 'i hate', 'i hate this', 'worst ever',
    'fire this', 'should be fired', 'get fired', 'quit teaching', 'leave school',
    'should resign', 'resign now', 'resign already', 'stop teaching', 'dont teach',
    'you suck', 'so dumb', 'so stupid', 'so bad', 'not good', 'no one likes you',
    'nobody likes you', 'hate this teacher', 'hate this class', 'hate this subject',
    'terrible school', 'bad school', 'worst school', 'trash class', 'hate studying',
    'drop out', 'shut up', 'shut your mouth', 'shut the hell up', 'get lost', 'go away',
    'go die', 'kill yourself', 'die now', 'nonsense', 'stupid system', 'this sucks',
    'worst system', 'broken system', 'trash system', 'hate everything', 'fail you'
);

// Define comprehensive non-English words list (Bisaya, Tagalog, etc.)
$non_english_words = array(
    // Bisaya / Cebuano
    'buang', 'bogo', 'bugo', 'yawa', 'yawaon', 'piste', 'pisti', 'giatay',
    'giatayon', 'kagang', 'kagangon', 'pakyu', 'pakshet', 'shet', 'tilaan',
    'pangi', 'pangit', 'tapulan', 'way pulos', 'way ayo', 'inutil', 'ulaw',
    'samokan', 'baboy', 'yatak', 'animal', 'unggoy', 'loko', 'kabuang',
    'kabogo', 'way batasan', 'bati ug nawong', 'batig batasan', 'sabaw',
    'tonto', 'amaw', 'atang', 'baga ug nawong', 'sapoton', 'binuang',
    'ulahi', 'way klaro', 'basura', 'yati', 'yatisan', 'palahubog', 'bastos',
    'langas', 'palahubog', 'kawatan', 'way respeto', 'walay utok',
    'way grado', 'buangi', 'kulang sa pansin', 'buga', 'animal ka',
    'yati ka', 'tapulan ka', 'binuang man ni', 'kabuangon', 'sira imo utok',
    'tonto ni', 'libog', 'liboga', 'jakol', 'jakula', 'lapas', 'hubo', 'bilat',
    'pikoy', 'kiki', 'iyot', 'iyot ta', 'kantot', 'kantotan', 'putos',
    'titi', 'tite', 'utong', 'boto', 'puke', 'puking ina', 'pungkol', 'bayot',
    'bayoton', 'bayota', 'bayota ka', 'libog ka', 'hubog', 'hubog ka',
    'bastos ka', 'tikasan', 'yot', 'iyot mo', 'iyot tika','oten',

    // Tagalog / Filipino
    'tanga', 'bobo', 'gago', 'gaga', 'ulol', 'putang', 'putangina', 'putang ina',
    'pakyu', 'pakshet', 'tarantado', 'timang', 'gunggong', 'ungas', 'hayop',
    'demonyo', 'satanas', 'bwisit', 'buwisit', 'leche', 'punyeta', 'lintik',
    'bastos', 'malaswa', 'madumi', 'walang hiya', 'walang modo', 'walang kwenta',
    'siraulo', 'engot', 'abnoy', 'epal', 'chismosa', 'pakialamero', 'pakialamera',
    'hayop ka', 'lintik ka', 'peste ka', 'putragis', 'bwakanang ina mo',
    'ulol ka', 'tarantado ka', 'demonyo ka', 'bobo ka', 'tanga ka', 'siraulo ka',
    'animal ka', 'gago ka', 'inutil ka', 'walang silbi', 'walang utak', 'baliw',
    'tangina mo', 'tanginamo', 'pakshet ka', 'puke', 'kantot', 'iyot', 'jakol',
    'jakula', 'puki', 'kiki', 'susuka', 'bakat', 'tite', 'titi', 'utong', 'suso',
    'dede', 'panty', 'bra', 'pekpek', 'libog', 'malibog', 'malibog ka', 'jakulan',
    'kantutan', 'kantutan tayo', 'iyotan', 'pakyu ka', 'pakyung ina mo',
    'anak ng puta', 'anak ng pucha', 'putangina mo', 'pakshet mo', 'bwisit mo',
    'lintik mo', 'hayop mo', 'tangina', 'putragis mo', 'gago mong', 'tanga mong',
);
?>

<div class="col-lg-12">
	<div class="row">
		<div class="col-md-3">
			<div class="card card-outline card-primary">
				<div class="card-header" id="teacherSelector" style="cursor: pointer;">
					<div class="d-flex justify-content-between align-items-center">
						<div>
							<h5 class="card-title mb-0"><i class="fas fa-users"></i> Select Teachers to Evaluate</h5>
							<small class="text-dark-50">Click to view all available teachers</small>
							<br>
							<small class="text-white-50">Department: <?php echo $student_department; ?></small>
						</div>
						<div>
							<i class="fas fa-chevron-down" id="toggleIcon"></i>
						</div>
					</div>
				</div>
				<div class="card-body p-0" id="teacherList" style="display: none;">
					<div class="list-group list-group-flush">
						<?php 
						$applicable_count = 0;
						$total_count = 0;
						
						while($row=$restriction->fetch_array()):
							$teacher_key = $row['fid'] . '_' . $row['sid'];
							$is_evaluated = in_array($teacher_key, $evaluated_teachers);
							$total_count++;
							
							// Check if teacher teaches this subject and is in student's department
							$teacher_departments = explode(', ', $row['department'] ?? '');
							$teacher_subjects = explode(', ', $row['teacher_subjects'] ?? '');
							
							$in_department = in_array($student_department, $teacher_departments) || 
										   in_array($student_curriculum, $teacher_departments) ||
										   $row['restriction_id'] > 0;
							
							$subject_taught = in_array($row['subject'], $teacher_subjects);
							$is_applicable = $in_department && $subject_taught;
							
							if($is_applicable) $applicable_count++;
						?>
						<div class="list-group-item list-group-item-action teacher-item <?php echo !$is_applicable ? 'not-applicable' : ''; ?>" 
							 data-faculty-id="<?php echo $row['fid'] ?>" 
							 data-subject-id="<?php echo $row['sid'] ?>" 
							 data-restriction-id="<?php echo $row['restriction_id'] ?>"
							 data-teacher-name="<?php echo ucwords($row['faculty']) ?>"
							 data-subject-name="<?php echo $row['code'] . ' - ' . $row['subject'] ?>"
							 style="cursor: pointer; <?php echo !$is_applicable ? 'opacity: 0.5; background-color: #f8f9fa;' : '' ?>"
							 <?php echo !$is_applicable ? 'onclick="return false;"' : '' ?>>
							<div class="d-flex w-100 justify-content-between align-items-center">
								<div class="flex-grow-1">
									<h6 class="mb-1">
										<?php echo ucwords($row['faculty']) ?>
										<?php if($row['restriction_id'] > 0): ?>
											<span class="badge badge-success badge-sm ml-2">Assigned</span>
										<?php elseif($is_applicable): ?>
											<span class="badge badge-info badge-sm ml-2">Available</span>
										<?php else: ?>
											<span class="badge badge-secondary badge-sm ml-2">Not in Department</span>
										<?php endif; ?>
									</h6>
									<p class="mb-1 text-muted"><?php echo $row["code"] ?> - <?php echo $row['subject'] ?></p>
									<?php if(!$in_department): ?>
										<small class="text-warning"><i class="fas fa-exclamation-triangle"></i> Not in your department</small>
									<?php elseif(!$subject_taught): ?>
										<small class="text-warning"><i class="fas fa-exclamation-triangle"></i> Doesn't teach this subject</small>
									<?php endif; ?>
								</div>
								<div class="ml-2">
									<?php if($is_evaluated): ?>
										<span class="badge badge-success"><i class="fas fa-check"></i> Evaluated</span>
									<?php elseif($is_applicable): ?>
										<span class="badge badge-warning"><i class="fas fa-clock"></i> Pending</span>
									<?php else: ?>
										<span class="badge badge-secondary"><i class="fas fa-ban"></i> Not Applicable</span>
									<?php endif; ?>
								</div>
							</div>
						</div>
						<?php endwhile; ?>
						
						<?php if($total_count == 0): ?>
							<div class="list-group-item text-center text-muted">
								<i class="fas fa-users fa-2x mb-2"></i>
								<p>No teachers found for your department.</p>
								<small>Contact administrator if this seems incorrect.</small>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
			
			<!-- Evaluation Progress -->
			<div class="card card-outline card-info mt-3">
				<div class="card-header">
					<h6 class="card-title mb-0"><i class="fas fa-chart-pie"></i> Evaluation Progress</h6>
				</div>
				<div class="card-body">
					<?php 
					$evaluated_count = count($evaluated_teachers);
					$progress_percentage = $applicable_count > 0 ? round(($evaluated_count / $applicable_count) * 100) : 0;
					?>
					<div class="progress mb-2">
						<div class="progress-bar bg-success" role="progressbar" 
							 style="width: <?php echo $progress_percentage ?>%" 
							 aria-valuenow="<?php echo $progress_percentage ?>" 
							 aria-valuemin="0" aria-valuemax="100">
							<?php echo $progress_percentage ?>%
						</div>
					</div>
					<small class="text-muted">
						<?php echo $evaluated_count ?> of <?php echo $applicable_count ?> applicable teachers evaluated
					</small>
					<small class="text-muted d-block">
						Department: <?php echo $student_department; ?>
					</small>
				</div>
			</div>
		</div>	
		<div class="col-md-9">
			<div class="card card-outline card-info">
				<div class="card-header">
					<div class="d-flex justify-content-between align-items-center">
						<div>
							<h5 class="card-title mb-0">
								<i class="fas fa-clipboard-check"></i> Teacher Evaluation Form
							</h5>
							<small class="text-muted">Academic Year: <?php echo $_SESSION['academic']['year'].' '.(ordinal_suffix($_SESSION['academic']['semester'])) ?> Semester</small>
							<br>
							<small class="text-muted">Department: <?php echo $student_department; ?></small>
						</div>
						<!-- REMOVED SUBMIT BUTTON FROM HEADER -->
					</div>
				</div>
				<div class="card-body">
					<!-- Teacher Selection Message -->
					<div id="teacher-selection-message" class="text-center py-5">
						<i class="fas fa-user-tie fa-3x text-muted mb-3"></i>
						<h5 class="text-muted">Select a Teacher to Evaluate</h5>
						<p class="text-muted">Click on any teacher from the list on the left to start their evaluation</p>
						<small class="text-muted">Only teachers from your department (<?php echo $student_department; ?>) are shown</small>
					</div>
					
					<!-- Selected Teacher Information -->
					<div id="selected-teacher-info" style="display: none;">
						<div class="alert alert-primary mb-3">
							<div class="row align-items-center">
								<div class="col-md-8">
									<h6 class="mb-1"><i class="fas fa-user-tie"></i> Currently Evaluating:</h6>
									<h5 class="mb-0 text-primary" id="current-teacher-name"></h5>
									<small class="text-muted" id="current-subject-name"></small>
								</div>
								<div class="col-md-4 text-right">
									<span class="badge badge-primary badge-lg">
										<i class="fas fa-chalkboard-teacher"></i> Teacher Evaluation
									</span>
								</div>
							</div>
						</div>
						
						<!-- Rating Legend -->
						<div class="alert alert-info">
							<div class="row">
								<div class="col-md-8">
									<h6><i class="fas fa-info-circle"></i> Rating Scale:</h6>
									<div class="row">
										<div class="col-md-2 text-center">
											<span class="badge badge-danger">1</span><br>
											<small>Strongly Disagree</small>
										</div>
										<div class="col-md-2 text-center">
											<span class="badge badge-warning">2</span><br>
											<small>Disagree</small>
										</div>
										<div class="col-md-2 text-center">
											<span class="badge badge-secondary">3</span><br>
											<small>Uncertain</small>
										</div>
										<div class="col-md-2 text-center">
											<span class="badge badge-info">4</span><br>
											<small>Agree</small>
										</div>
										<div class="col-md-2 text-center">
											<span class="badge badge-success">5</span><br>
											<small>Strongly Agree</small>
										</div>
									</div>
								</div>
								<div class="col-md-4">
									<div class="text-center">
										<h6>Overall Rating</h6>
										<div id="overall-rating" class="h3 text-primary">0.0</div>
										<small class="text-muted">Average of all ratings</small>
									</div>
								</div>
							</div>
						</div>

						<form id="manage-evaluation">
							<input type="hidden" name="class_id" value="<?php echo $_SESSION['login_class_id'] ?>">
							<input type="hidden" name="faculty_id" id="form-faculty-id" value="">
							<input type="hidden" name="restriction_id" id="form-restriction-id" value="">
							<input type="hidden" name="subject_id" id="form-subject-id" value="">
							<input type="hidden" name="academic_id" value="<?php echo $_SESSION['academic']['id'] ?>">
							
							<?php 
							$q_arr = array();
							
							// FIX: Always use criteria from academic year that HAS criteria
							// 1. Pangitaa ang academic year nga naay criteria
							$academic_with_criteria = $conn->query("SELECT academic_id FROM question_list LIMIT 1");

							// 2. Kung naay academic year nga naay criteria, gamita ang academic_id niini
							if($academic_with_criteria->num_rows > 0) {
								$academic_data = $academic_with_criteria->fetch_assoc();
								$academic_id_to_use = $academic_data['academic_id'];
							} else {
								// 3. Kung walay criteria bisan asa, gamita ang current academic year
								$academic_id_to_use = $_SESSION['academic']['id'];
							}

							// 4. Gamita ang academic_id nga naay criteria para makuha ang questions
							$criteria = $conn->query("SELECT * FROM criteria_list where id in 
								(SELECT criteria_id FROM question_list where academic_id = $academic_id_to_use) 
								order by abs(order_by) asc ");
							
							while($crow = $criteria->fetch_assoc()):
							?>
							<div class="card card-outline card-secondary mb-4">
								<div class="card-header">
									<h6 class="card-title mb-0">
										<i class="fas fa-star"></i> <?php echo $crow['criteria'] ?>
									</h6>
								</div>
								<div class="card-body">
									<?php 
									$questions = $conn->query("SELECT * FROM question_list where criteria_id = {$crow['id']} and academic_id = $academic_id_to_use order by abs(order_by) asc ");
									while($row=$questions->fetch_assoc()):
									$q_arr[$row['id']] = $row;
									?>
									<div class="row mb-3 align-items-center">
										<div class="col-md-6">
											<label class="mb-0">
												<?php echo $row['question'] ?>
												<input type="hidden" name="qid[]" value="<?php echo $row['id'] ?>">
											</label>
										</div>
										<div class="col-md-6">
											<div class="rating-group d-flex justify-content-end">
												<?php 
												for($c=1;$c<=5;$c++): 
												?>
												<div class="rating-item mx-1">
													<input type="radio" name="rate[<?php echo $row['id'] ?>]" 
														   id="qradio<?php echo $row['id'].'_'.$c ?>" 
														   value="<?php echo $c ?>" 
														   class="rating-input">
													<label for="qradio<?php echo $row['id'].'_'.$c ?>" 
														   class="rating-label btn btn-outline-<?php 
														   echo $c == 1 ? 'danger' : 
														   ($c == 2 ? 'warning' : 
														   ($c == 3 ? 'secondary' : 
														   ($c == 4 ? 'info' : 'success'))); 
														   ?> btn-sm">
														<?php echo $c ?>
													</label>
												</div>
												<?php endfor; ?>
											</div>
										</div>
									</div>
									<?php endwhile; ?>
								</div>
							</div>
							<?php endwhile; ?>

							<!-- Feedback Section -->
							<div class="card card-outline card-warning">
								<div class="card-header">
									<h6 class="card-title mb-0">
										<i class="fas fa-comments"></i> Additional Feedback & Comments
									</h6>
								</div>
								<div class="card-body">
									<!-- Language and Content Warning -->
									<div class="alert alert-warning" id="content-warning" style="display: none;">
										<i class="fas fa-exclamation-triangle"></i>
										<span id="warning-message"></span>
									</div>
									
									<div class="row">
										<div class="col-md-6">
											<div class="form-group">
												<label for="strengths">Teacher's Strengths</label>
												<textarea class="form-control" id="strengths" name="strengths" rows="3" 
														  placeholder="What are the teacher's strengths? What do they do well?"></textarea>
												<small class="form-text text-muted">
													<i class="fas fa-language"></i> English only. Please provide constructive and respectful feedback.
												</small>
											</div>
										</div>
										<div class="col-md-6">
											<div class="form-group">
												<label for="improvements">Areas for Improvement</label>
												<textarea class="form-control" id="improvements" name="improvements" rows="3" 
														  placeholder="What could the teacher improve on?"></textarea>
												<small class="form-text text-muted">
													<i class="fas fa-language"></i> English only. Be constructive and professional in your suggestions.
												</small>
											</div>
										</div>
									</div>
									<div class="form-group">
										<label for="comments">General Comments</label>
										<textarea class="form-control" id="comments" name="comments" rows="4" 
												  placeholder="Any additional comments or suggestions for the teacher..."></textarea>
										<small class="form-text text-muted">
											<i class="fas fa-language"></i> English only. Please maintain a respectful and professional tone.
										</small>
									</div>
									<div class="row">
										<div class="col-md-6">
											<div class="form-group">
												<label for="overall_satisfaction">Overall Satisfaction</label>
												<select class="form-control" id="overall_satisfaction" name="overall_satisfaction">
													<option value="">Select satisfaction level</option>
													<option value="5">Very Satisfied</option>
													<option value="4">Satisfied</option>
													<option value="3">Neutral</option>
													<option value="2">Dissatisfied</option>
													<option value="1">Very Dissatisfied</option>
												</select>
											</div>
										</div>
										<div class="col-md-6">
											<div class="form-group">
												<label for="recommend">Would you recommend this teacher?</label>
												<select class="form-control" id="recommend" name="recommend">
													<option value="">Select option</option>
													<option value="yes">Yes, definitely</option>
													<option value="maybe">Maybe</option>
													<option value="no">No</option>
												</select>
											</div>
										</div>
									</div>

									<!-- SUBMIT BUTTON MOVED TO BOTTOM -->
									<div class="text-center mt-4">
										<button class="btn btn-lg btn-primary bg-gradient-primary" id="submit-evaluation" style="display: none;">
											<i class="fas fa-paper-plane"></i> Submit Evaluation
										</button>
									</div>
								</div>
							</div>
						</form>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<style>
.rating-group {
    display: flex;
    align-items: center;
}

.rating-item {
    position: relative;
}

.rating-input {
    display: none;
}

.rating-label {
    cursor: pointer;
    transition: all 0.2s ease;
    min-width: 40px;
    text-align: center;
}

.rating-input:checked + .rating-label {
    transform: scale(1.1);
    box-shadow: 0 0 10px rgba(0,0,0,0.2);
    font-weight: bold;
}

.rating-label:hover {
    transform: scale(1.05);
}

/* Ensure selected rating maintains its color */
.rating-input:checked + .rating-label.btn-outline-danger {
    background-color: #dc3545 !important;
    border-color: #dc3545 !important;
    color: #212529 !important; /* Changed from white to dark */
}

.rating-input:checked + .rating-label.btn-outline-warning {
    background-color: #ffc107 !important;
    border-color: #ffc107 !important;
    color: #212529 !important;
}

.rating-input:checked + .rating-label.btn-outline-secondary {
    background-color: #6c757d !important;
    border-color: #6c757d !important;
    color: #212529 !important; /* Changed from white to dark */
}

.rating-input:checked + .rating-label.btn-outline-info {
    background-color: #17a2b8 !important;
    border-color: #17a2b8 !important;
    color: #212529 !important; /* Changed from white to dark */
}

.rating-input:checked + .rating-label.btn-outline-success {
    background-color: #28a745 !important;
    border-color: #28a745 !important;
    color: #212529 !important; /* Changed from white to dark */
}

.card-header {
    background: linear-gradient(45deg, #dbeafe, #bfdbfe);
    color: #1e3a8a;
    border-bottom: 2px solid #3b82f6;
}
.card-outline.card-secondary .card-header {
    background: linear-gradient(45deg, #6c757d, #5a6268);
    color: #212529 !important; /* Changed from white to dark */
}

.card-outline.card-warning .card-header {
    background: linear-gradient(45deg, #ffc107, #e0a800);
    color: #212529;
}

.alert-info {
    background: linear-gradient(45deg, #d1ecf1, #bee5eb);
    border: 1px solid #bee5eb;
    color: #212529 !important; /* Changed from white to dark */
}

.alert-primary {
    background: linear-gradient(45deg, #cce7ff, #b3d9ff);
    border: 1px solid #b3d9ff;
    color: #212529 !important; /* Changed from white to dark */
}

.badge-lg {
    font-size: 1em;
    padding: 0.6em 1em;
}

.badge {
    font-size: 0.9em;
    padding: 0.5em 0.8em;
}

.badge-sm {
    font-size: 0.75em;
    padding: 0.25em 0.5em;
}

.list-group-item .badge {
    font-size: 0.7em;
    padding: 0.2em 0.4em;
}

/* Teacher selector styles */
#teacherSelector {
    transition: all 0.3s ease;
}

#teacherSelector:hover {
    background: linear-gradient(45deg, #0056b3, #007bff) !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

#toggleIcon {
    transition: transform 0.3s ease;
}

#teacherList {
    border-top: 1px solid rgba(255,255,255,0.2);
}

/* Active teacher item - LIGHT BACKGROUND FOR BETTER READABILITY */
.teacher-item.active {
    background-color: #e3f2fd !important; /* Light blue background */
    border-left: 4px solid #2196f3 !important;
    color: #212529 !important; /* Dark text for better contrast */
}

.teacher-item.active h6,
.teacher-item.active p,
.teacher-item.active small {
    color: #212529 !important; /* Ensure all text is dark */
}

/* Disabled items */
.teacher-item.not-applicable {
    cursor: not-allowed !important;
}

.teacher-item.not-applicable:hover {
    background-color: #f8f9fa !important;
}

/* Warning styles */
#content-warning {
    background: linear-gradient(45deg, #fff3cd, #ffeaa7);
    border: 1px solid #ffc107;
    color: #856404;
}

/* Invalid field styles */
.is-invalid {
    border: 2px solid #dc3545 !important;
    background-color: #f8d7da !important;
}

.is-invalid:focus {
    border-color: #dc3545 !important;
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
}

/* Submit button styles */
#submit-evaluation {
    padding: 12px 30px;
    font-size: 1.1em;
    font-weight: bold;
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
    transition: all 0.3s ease;
}

#submit-evaluation:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
}
</style>

<script>
$(document).ready(function(){
    if('<?php echo $_SESSION['academic']['status'] ?>' == 0){
        uni_modal("Information","<?php echo $_SESSION['login_view_folder'] ?>not_started.php")
    }else if('<?php echo $_SESSION['academic']['status'] ?>' == 2){
        uni_modal("Information","<?php echo $_SESSION['login_view_folder'] ?>closed.php")
    }
    
    let currentTeacher = null;
    let existingEvaluations = <?php echo json_encode($evaluated_teachers) ?>;
    
    // Define bad words list (same as PHP for consistency)
    const badWords = <?php echo json_encode($bad_words) ?>;
    
    // Define non-English words list (Bisaya, Tagalog, etc.)
    const nonEnglishWords = <?php echo json_encode($non_english_words) ?>;
    
    // Function to check for bad words
    function containsBadWords(text) {
        if (!text) return false;
        
        const lowerText = text.toLowerCase();
        const foundBadWords = [];
        
        badWords.forEach(word => {
            // Use regex to match whole words only
            const regex = new RegExp('\\b' + word + '\\b', 'i');
            if (regex.test(lowerText)) {
                foundBadWords.push(word);
            }
        });
        
        return foundBadWords.length > 0 ? foundBadWords : false;
    }
    
    // Function to detect non-English words
    function containsNonEnglish(text) {
        if (!text || text.trim() === '') return {hasIssue: false, foundWords: []};
        
        const words = text.toLowerCase().split(/\s+/);
        const foundWords = [];
        
        words.forEach(word => {
            // Clean the word from punctuation
            const cleanWord = word.replace(/[.,!?;:'"()]/g, '');
            if (nonEnglishWords.includes(cleanWord) && cleanWord.length > 2) {
                foundWords.push(cleanWord);
            }
        });
        
        return {
            hasIssue: foundWords.length > 0,
            foundWords: [...new Set(foundWords)] // Remove duplicates
        };
    }
    
    // Function to validate comment fields
    function validateComments() {
        const fields = [
            { id: 'strengths', name: 'Strengths' },
            { id: 'improvements', name: 'Areas for Improvement' },
            { id: 'comments', name: 'General Comments' }
        ];
        
        let hasBadWords = false;
        let hasNonEnglish = false;
        let badWordsList = [];
        let nonEnglishList = [];
        let fieldWithIssue = '';
        let issueType = ''; // 'badwords' or 'nonenglish'
        
        for (const field of fields) {
            const text = $(`#${field.id}`).val();
            
            // Check for bad words first
            const foundBadWords = containsBadWords(text);
            if (foundBadWords) {
                hasBadWords = true;
                badWordsList = [...new Set([...badWordsList, ...foundBadWords])];
                fieldWithIssue = field.name;
                issueType = 'badwords';
                break;
            }
            
            // Check for non-English words
            const nonEnglishCheck = containsNonEnglish(text);
            if (nonEnglishCheck.hasIssue) {
                hasNonEnglish = true;
                nonEnglishList = [...new Set([...nonEnglishList, ...nonEnglishCheck.foundWords])];
                fieldWithIssue = field.name;
                issueType = 'nonenglish';
                break;
            }
        }
        
        return {
            isValid: !hasBadWords && !hasNonEnglish,
            hasBadWords: hasBadWords,
            hasNonEnglish: hasNonEnglish,
            badWords: badWordsList,
            nonEnglishWords: nonEnglishList,
            field: fieldWithIssue,
            issueType: issueType
        };
    }
    
    // Function to show warning - SAME FORMAT AS YOUR PICTURE
    function showWarning(validation) {
        const warningDiv = $('#content-warning');
        const messageSpan = $('#warning-message');
        
        if (validation.hasBadWords) {
            const wordsList = validation.badWords.map(word => `<strong>"${word}"</strong>`).join(', ');
            messageSpan.html(`Your comment in <strong>${validation.field}</strong> contains inappropriate language (${wordsList}). Please provide constructive and respectful feedback.`);
        } else if (validation.hasNonEnglish) {
            const wordsList = validation.nonEnglishWords.map(word => `<strong>"${word}"</strong>`).join(', ');
            messageSpan.html(`Your comment in <strong>${validation.field}</strong> contains non-English language (${wordsList}). Please use English language only and provide constructive feedback.`);
        }
        
        warningDiv.slideDown();
        
        // Scroll to warning
        $('html, body').animate({
            scrollTop: warningDiv.offset().top - 100
        }, 500);
    }
    
    // Function to hide warning
    function hideWarning() {
        $('#content-warning').slideUp();
    }
    
    // Real-time validation on comment fields
    $('#strengths, #improvements, #comments').on('input', function() {
        const validation = validateComments();
        if (!validation.isValid) {
            showWarning(validation);
            $(this).addClass('is-invalid');
        } else {
            hideWarning();
            $(this).removeClass('is-invalid');
        }
    });
    
    // Teacher selection functionality - only for applicable teachers
    $('.teacher-item:not(.not-applicable)').click(function(){
        const facultyId = $(this).data('faculty-id');
        const subjectId = $(this).data('subject-id');
        const restrictionId = $(this).data('restriction-id');
        const teacherName = $(this).data('teacher-name');
        const subjectName = $(this).data('subject-name');
        
        // Update current teacher
        currentTeacher = {
            faculty_id: facultyId,
            subject_id: subjectId,
            restriction_id: restrictionId,
            teacher_name: teacherName,
            subject_name: subjectName
        };
        
        // Update form fields
        $('#form-faculty-id').val(facultyId);
        $('#form-subject-id').val(subjectId);
        $('#form-restriction-id').val(restrictionId);
        
        // Update display
        $('#current-teacher-name').text(teacherName);
        $('#current-subject-name').text(subjectName);
        
        // Show evaluation form and hide selection message
        $('#teacher-selection-message').hide();
        $('#selected-teacher-info').show();
        $('#submit-evaluation').show();
        
        // Reset form and hide any warnings
        resetForm();
        hideWarning();
        
        // Load existing evaluation if available
        loadExistingEvaluation(facultyId, subjectId, restrictionId);
        
        // Update teacher list styling
        $('.teacher-item').removeClass('active');
        $(this).addClass('active');
    });
    
    // Prevent clicking on non-applicable teachers
    $('.teacher-item.not-applicable').click(function(e){
        e.preventDefault();
        alert_toast("This teacher is not applicable for your department or doesn't teach this subject.", "warning");
        return false;
    });
    
    // Load existing evaluation data
    function loadExistingEvaluation(facultyId, subjectId, restrictionId) {
        $.ajax({
            url: 'ajax.php?action=get_existing_evaluation',
            method: 'POST',
            data: {
                faculty_id: facultyId,
                subject_id: subjectId,
                restriction_id: restrictionId,
                academic_id: <?php echo $_SESSION['academic']['id'] ?>
            },
            success: function(response) {
                if(response && response !== '0') {
                    try {
                        const data = JSON.parse(response);
                        if(data.evaluation) {
                            // Load ratings
                            if(data.answers) {
                                data.answers.forEach(function(answer) {
                                    $(`input[name="rate[${answer.question_id}]"][value="${answer.rate}"]`).prop('checked', true);
                                });
                            }
                            
                            // Load feedback
                            if(data.evaluation.strengths) $('#strengths').val(data.evaluation.strengths);
                            if(data.evaluation.improvements) $('#improvements').val(data.evaluation.improvements);
                            if(data.evaluation.comments) $('#comments').val(data.evaluation.comments);
                            if(data.evaluation.overall_satisfaction) $('#overall_satisfaction').val(data.evaluation.overall_satisfaction);
                            if(data.evaluation.recommend) $('#recommend').val(data.evaluation.recommend);
                            
                            // Update button text
                            $('#submit-evaluation').html('<i class="fas fa-save"></i> Update Evaluation');
                            
                            calculateOverallRating();
                        }
                    } catch(e) {
                        console.log('Error parsing existing evaluation data');
                    }
                } else {
                    // No existing evaluation, reset form
                    resetForm();
                    $('#submit-evaluation').html('<i class="fas fa-paper-plane"></i> Submit Evaluation');
                }
            },
            error: function() {
                console.log('Error loading existing evaluation');
                resetForm();
            }
        });
    }
    
    // Reset form to default state
    function resetForm() {
        $('#manage-evaluation')[0].reset();
        $('input[type="radio"]').prop('checked', false);
        $('#strengths, #improvements, #comments').removeClass('is-invalid');
        $('#overall-rating').text('0.0').removeClass().addClass('h3 text-primary');
        hideWarning();
    }
    
    // Calculate overall rating
    function calculateOverallRating() {
        let total = 0;
        let count = 0;
        $('input[type="radio"]:checked').each(function() {
            total += parseInt($(this).val());
            count++;
        });
        const average = count > 0 ? (total / count).toFixed(1) : '0.0';
        $('#overall-rating').text(average);
        
        // Update color based on rating
        const rating = parseFloat(average);
        if (rating >= 4.5) {
            $('#overall-rating').removeClass().addClass('h3 text-success');
        } else if (rating >= 3.5) {
            $('#overall-rating').removeClass().addClass('h3 text-info');
        } else if (rating >= 2.5) {
            $('#overall-rating').removeClass().addClass('h3 text-warning');
        } else {
            $('#overall-rating').removeClass().addClass('h3 text-danger');
        }
    }
    
    // Calculate initial rating
    calculateOverallRating();
    
    // Recalculate when ratings change
    $(document).on('change', 'input[type="radio"]', function() {
        calculateOverallRating();
    });
    
    // Form submission
    $('#submit-evaluation').click(function(e){
        e.preventDefault();
        
        if(!currentTeacher) {
            alert_toast("Please select a teacher to evaluate first.", "error");
            return false;
        }
        
        // Check for language and content issues
        const validation = validateComments();
        if (!validation.isValid) {
            showWarning(validation);
            
            if (validation.hasBadWords) {
                alert_toast("Please remove inappropriate language from your comments before submitting. Use constructive and respectful feedback.", "error");
            } else if (validation.hasNonEnglish) {
                alert_toast("Please use English language only in your comments. Non-English words are not allowed.", "error");
            }
            
            return false;
        }
        
        // Check if all questions are answered
        let unansweredQuestions = [];
        
        // Check each question group by name attribute
        $('input[name^="rate["]').each(function() {
            let questionName = $(this).attr('name');
            let isAnswered = false;
            
            // Check if any radio button in this question group is selected
            $('input[name="' + questionName + '"]').each(function() {
                if ($(this).is(':checked')) {
                    isAnswered = true;
                    return false; // break the inner loop
                }
            });
            
            // If this question group hasn't been checked yet, add to unanswered
            if (!isAnswered && unansweredQuestions.indexOf(questionName) === -1) {
                unansweredQuestions.push(questionName);
            }
        });
        
        if (unansweredQuestions.length > 0) {
            alert_toast("Please answer all evaluation questions before submitting. You have " + unansweredQuestions.length + " unanswered question(s).", "error");
            return false;
        }
        
        // Check if overall satisfaction is selected
        if (!$('#overall_satisfaction').val()) {
            alert_toast("Please select your overall satisfaction level.", "error");
            return false;
        }
        
        // Check if recommendation is selected
        if (!$('#recommend').val()) {
            alert_toast("Please indicate whether you would recommend this teacher.", "error");
            return false;
        }
        
        start_load();
        $.ajax({
            url:'ajax.php?action=save_evaluation',
            method:'POST',
            data:$('#manage-evaluation').serialize(),
            success:function(resp){
                if(resp == 1){
                    // Update progress
                    updateProgress();
                    
                    // Update teacher status in list
                    const teacherKey = currentTeacher.faculty_id + '_' + currentTeacher.subject_id;
                    if(!existingEvaluations.includes(teacherKey)) {
                        existingEvaluations.push(teacherKey);
                    }
                    
                    // Update the teacher item in the list
                    $(`.teacher-item[data-faculty-id="${currentTeacher.faculty_id}"][data-subject-id="${currentTeacher.subject_id}"]`)
                        .find('.badge')
                        .removeClass('badge-warning')
                        .addClass('badge-success')
                        .html('<i class="fas fa-check"></i> Evaluated');
                    
                    alert_toast("Evaluation submitted successfully! Thank you for your professional feedback.", "success");
                    
                    // Reset form for next teacher
                    setTimeout(function(){
                        resetForm();
                        $('#submit-evaluation').html('<i class="fas fa-paper-plane"></i> Submit Evaluation');
                    }, 2000);
                } else {
                    alert_toast("An error occurred while submitting the evaluation. Please try again.", "error");
                }
            },
            error: function() {
                alert_toast("An error occurred while submitting the evaluation. Please try again.", "error");
            },
            complete: function() {
                end_load();
            }
        });
    });
    
    // Update progress bar
    function updateProgress() {
        const applicableTeachers = $('.teacher-item:not(.not-applicable)').length;
        const evaluatedCount = existingEvaluations.length;
        const progressPercentage = applicableTeachers > 0 ? Math.round((evaluatedCount / applicableTeachers) * 100) : 0;
        
        $('.progress-bar').css('width', progressPercentage + '%').text(progressPercentage + '%');
        $('.progress-bar').attr('aria-valuenow', progressPercentage);
        
        // Update progress text
        $('.progress-bar').parent().next('small').text(evaluatedCount + ' of ' + applicableTeachers + ' applicable teachers evaluated');
    }
    
    // Add some interactivity
    $('.rating-label').hover(
        function() {
            $(this).addClass('shadow-sm');
        },
        function() {
            $(this).removeClass('shadow-sm');
        }
    );
    
    // Teacher selector toggle functionality
    $('#teacherSelector').click(function() {
        $('#teacherList').slideToggle(300);
        $('#toggleIcon').toggleClass('fa-chevron-down fa-chevron-up');
    });
    
    // Auto-expand teacher list if there are teachers to evaluate
    if($('.teacher-item:not(.not-applicable)').length > 0) {
        $('#teacherList').show();
        $('#toggleIcon').removeClass('fa-chevron-down').addClass('fa-chevron-up');
    }
});
</script>