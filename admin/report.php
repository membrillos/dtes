
<?php include('db_connect.php'); ?>
<?php $faculty_id = isset($_GET['fid']) ? $_GET['fid'] : '' ; ?>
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
?>
<div class="col-lg-12">
	<div class="callout callout-info">
		<div class="d-flex w-100 justify-content-center align-items-center">
			<label for="faculty">Select Faculty</label>
			<div class=" mx-2 col-md-4">
			<select name="" id="faculty_id" class="form-control form-control-sm select2">
				<option value=""></option>
				<?php 
				$faculty = $conn->query("SELECT *,concat(firstname,' ',lastname) as name FROM faculty_list order by concat(firstname,' ',lastname) asc");
				$f_arr = array();
				$fname = array();
				while($row=$faculty->fetch_assoc()):
					$f_arr[$row['id']]= $row;
					$fname[$row['id']]= ucwords($row['name']);
				?>
				<option value="<?php echo $row['id'] ?>" <?php echo isset($faculty_id) && $faculty_id == $row['id'] ? "selected" : "" ?>><?php echo ucwords($row['name']) ?></option>
				<?php endwhile; ?>
			</select>
			</div>
		</div>
	</div>
	<div class="row">
		<div class="col-md-12 mb-1">
			<div class="d-flex justify-content-end w-100">
				<button class="btn btn-sm btn-success bg-gradient-success" style="display:none" id="print-btn"><i class="fa fa-print"></i> Print</button>
			</div>
		</div>
	</div>
	<div class="row">
		<div class="col-md-3">
			<div class="callout callout-info">
				<div class="list-group" id="class-list">
					
				</div>
			</div>
		</div>
		<div class="col-md-9">
			<div class="callout callout-info" id="printable">
			<div>
			<h3 class="text-center">Evaluation Report</h3>
			<hr>
			<table width="100%">
					<tr>
						<td width="50%"><p><b>Faculty: <span id="fname"></span></b></p></td>
						<td width="50%"><p><b>Academic Year: <span id="ay"><?php echo $_SESSION['academic']['year'].' '.(ordinal_suffix($_SESSION['academic']['semester'])) ?> Semester</span></b></p></td>
					</tr>
					<tr>
						<td width="50%"><p><b>Class: <span id="classField"></span></b></p></td>
						<td width="50%"><p><b>Subject: <span id="subjectField"></span></b></p></td>
					</tr>
			</table>
				<p class=""><b>Total Student Evaluated: <span id="tse"></span></b></p>
			</div>
				<fieldset class="border border-info p-2 w-100">
				   <legend  class="w-auto">Rating Legend</legend>
				   <p>5 = Strongly Agree, 4 = Agree, 3 = Uncertain, 2 = Disagree, 1 = Strongly Disagree</p>
				</fieldset>
				
				<!-- Enhanced Feedback Section -->
				<div id="feedback-section" style="display:none;">
					<fieldset class="border border-success p-3 w-100 mb-3">
						<legend class="w-auto text-success"><i class="fas fa-comments"></i> Student Feedback Summary</legend>
						<div class="row">
							<div class="col-md-6">
								<h6 class="text-success"><i class="fas fa-thumbs-up"></i> Overall Satisfaction</h6>
								<div id="satisfaction-chart" class="mb-3"></div>
							</div>
							<div class="col-md-6">
								<h6 class="text-success"><i class="fas fa-star"></i> Recommendation Rate</h6>
								<div id="recommendation-chart" class="mb-3"></div>
							</div>
						</div>
						<div class="row">
							<div class="col-md-12">
								<h6 class="text-success"><i class="fas fa-lightbulb"></i> Key Strengths</h6>
								<div id="strengths-list" class="mb-3"></div>
							</div>
						</div>
						<div class="row">
							<div class="col-md-12">
								<h6 class="text-success"><i class="fas fa-tools"></i> Areas for Improvement</h6>
								<div id="improvements-list" class="mb-3"></div>
							</div>
						</div>
						<div class="row">
							<div class="col-md-12">
								<h6 class="text-success"><i class="fas fa-comment"></i> Additional Comments</h6>
								<div id="comments-list" class="mb-3"></div>
							</div>
						</div>
					</fieldset>
				</div>
				
				<?php 
							$q_arr = array();
						$criteria = $conn->query("SELECT * FROM criteria_list where id in (SELECT criteria_id FROM question_list where academic_id = {$_SESSION['academic']['id']} ) order by abs(order_by) asc ");
						while($crow = $criteria->fetch_assoc()):
					?>
					<table class="table table-condensed wborder">
						<thead>
							<tr class="bg-gradient-secondary">
								<th class=" p-1"><b><?php echo $crow['criteria'] ?></b></th>
								<th width="5%" class="text-center">1</th>
								<th width="5%" class="text-center">2</th>
								<th width="5%" class="text-center">3</th>
								<th width="5%" class="text-center">4</th>
								<th width="5%" class="text-center">5</th>
							</tr>
						</thead>
						<tbody class="tr-sortable">
							<?php 
							$questions = $conn->query("SELECT * FROM question_list where criteria_id = {$crow['id']} and academic_id = {$_SESSION['academic']['id']} order by abs(order_by) asc ");
							while($row=$questions->fetch_assoc()):
							$q_arr[$row['id']] = $row;
							?>
							<tr class="bg-white">
								<td class="p-1" width="40%">
									<?php echo $row['question'] ?>
								</td>
								<?php for($c=1;$c<=5;$c++): ?>
								<td class="text-center">
									<span class="rate_<?php echo $c.'_'.$row['id'] ?> rates"></span>
			                      </div>
								</td>
								<?php endfor; ?>
							</tr>
							<?php endwhile; ?>
						</tbody>
					</table>
					<?php endwhile; ?>
			</div>
		</div>
	</div>
</div>
<style>
	.list-group-item:hover{
		color: black !important;
		font-weight: 700 !important;
	}
	
	/* Enhanced Feedback Styling */
	.feedback-item {
		background: #f8f9fa;
		border-left: 4px solid #28a745;
		padding: 10px;
		margin-bottom: 10px;
		border-radius: 5px;
	}
	
	.feedback-item.negative {
		border-left-color: #dc3545;
	}
	
	.satisfaction-bar {
		height: 20px;
		background: #e9ecef;
		border-radius: 10px;
		overflow: hidden;
		margin-bottom: 5px;
	}
	
	.satisfaction-fill {
		height: 100%;
		background: linear-gradient(90deg, #28a745, #20c997);
		transition: width 0.3s ease;
	}
	
	.strength-tag, .improvement-tag {
		display: inline-block;
		background: #007bff;
		color: white;
		padding: 2px 8px;
		border-radius: 12px;
		font-size: 0.8em;
		margin: 2px;
	}
	
	.improvement-tag {
		background: #dc3545;
	}
</style>
<noscript>
	<style>
		table{
			width:100%;
			border-collapse: collapse;
		}
		table.wborder tr,table.wborder td,table.wborder th{
			border:1px solid gray;
			padding: 3px
		}
		table.wborder thead tr{
			background: #6c757d linear-gradient(180deg,#828a91,#6c757d) repeat-x!important;
    		color: #fff;
		}
		.text-center{
			text-align:center;
		} 
		.text-right{
			text-align:right;
		} 
		.text-left{
			text-align:left;
		} 
	</style>
</noscript>
<script>
	$(document).ready(function(){
		$('#faculty_id').change(function(){
			if($(this).val() > 0)
			window.history.pushState({}, null, './index.php?page=report&fid='+$(this).val());
			load_class()
		})
		if($('#faculty_id').val() > 0)
			load_class()
	})
	function load_class(){
		start_load()
		var fname = <?php echo json_encode($fname) ?>;
		$('#fname').text(fname[$('#faculty_id').val()])
		$.ajax({
			url:"ajax.php?action=get_class",
			method:'POST',
			data:{fid:$('#faculty_id').val()},
			error:function(err){
				console.log(err)
				alert_toast("An error occured",'error')
				end_load()
			},
			success:function(resp){
				if(resp){
					resp = JSON.parse(resp)
					if(Object.keys(resp).length <= 0 ){
						$('#class-list').html('<a href="javascript:void(0)" class="list-group-item list-group-item-action disabled">No data to be display.</a>')
					}else{
						$('#class-list').html('')
						Object.keys(resp).map(k=>{
						$('#class-list').append('<a href="javascript:void(0)" data-json=\''+JSON.stringify(resp[k])+'\' data-id="'+resp[k].id+'" class="list-group-item list-group-item-action show-result">'+resp[k].class+' - '+resp[k].subj+'</a>')
						})

					}
				}
			},
			complete:function(){
				end_load()
				anchor_func()
				if('<?php echo isset($_GET['rid']) ?>' == 1){
					$('.show-result[data-id="<?php echo isset($_GET['rid']) ? $_GET['rid'] : '' ?>"]').trigger('click')
				}else{
					$('.show-result').first().trigger('click')
				}
			}
		})
	}
	function anchor_func(){
		$('.show-result').click(function(){
			var vars = [], hash;
			var data = $(this).attr('data-json')
				data = JSON.parse(data)
			var _href = location.href.slice(window.location.href.indexOf('?') + 1).split('&');
			for(var i = 0; i < _href.length; i++)
				{
					hash = _href[i].split('=');
					vars[hash[0]] = hash[1];
				}
			window.history.pushState({}, null, './index.php?page=report&fid='+vars.fid+'&rid='+data.id);
			load_report(vars.fid,data.sid,data.id);
			$('#subjectField').text(data.subj)
			$('#classField').text(data.class)
			$('.show-result.active').removeClass('active')
			$(this).addClass('active')
		})
	}
	function load_report($faculty_id, $subject_id,$class_id){
		if($('#preloader2').length <= 0)
		start_load()
		$.ajax({
			url:'ajax.php?action=get_report',
			method:"POST",
			data:{faculty_id: $faculty_id,subject_id:$subject_id,class_id:$class_id},
			error:function(err){
				console.log(err)
				alert_toast("An Error Occured.","error");
				end_load()
			},
			success:function(resp){
				if(resp){
					resp = JSON.parse(resp)
					if(Object.keys(resp).length <= 0){
						$('.rates').text('')
						$('#tse').text('')
						$('#print-btn').hide()
						$('#feedback-section').hide()
					}else{
						$('#print-btn').show()
						$('#tse').text(resp.tse)
						$('.rates').text('-')
						var data = resp.data
						Object.keys(data).map(q=>{
							Object.keys(data[q]).map(r=>{
								console.log($('.rate_'+r+'_'+q),data[q][r])
								$('.rate_'+r+'_'+q).text(data[q][r]+'%')
							})
						})
						
						// Load enhanced feedback data
						load_feedback_data($faculty_id, $subject_id, $class_id);
					}
					
				}
			},
			complete:function(){
				end_load()
			}
		})
	}
	
	function load_feedback_data($faculty_id, $subject_id, $class_id){
		$.ajax({
			url:'ajax.php?action=get_feedback_data',
			method:"POST",
			data:{faculty_id: $faculty_id, subject_id:$subject_id, class_id:$class_id},
			success:function(resp){
				if(resp){
					resp = JSON.parse(resp)
					if(Object.keys(resp).length > 0){
						$('#feedback-section').show()
						
						// Display satisfaction chart
						if(resp.satisfaction_data){
							displaySatisfactionChart(resp.satisfaction_data)
						}
						
						// Display recommendation chart
						if(resp.recommendation_data){
							displayRecommendationChart(resp.recommendation_data)
						}
						
						// Display strengths
						if(resp.strengths && resp.strengths.length > 0){
							displayStrengths(resp.strengths)
						}
						
						// Display improvements
						if(resp.improvements && resp.improvements.length > 0){
							displayImprovements(resp.improvements)
						}
						
						// Display comments
						if(resp.comments && resp.comments.length > 0){
							displayComments(resp.comments)
						}
					}
				}
			}
		})
	}
	
	function displaySatisfactionChart(data){
		var html = '<div class="satisfaction-bar">';
		html += '<div class="satisfaction-fill" style="width: ' + data.average + '%"></div>';
		html += '</div>';
		html += '<small class="text-muted">Average Satisfaction: ' + data.average + '%</small>';
		$('#satisfaction-chart').html(html)
	}
	
	function displayRecommendationChart(data){
		var html = '<div class="satisfaction-bar">';
		html += '<div class="satisfaction-fill" style="width: ' + data.recommend_rate + '%"></div>';
		html += '</div>';
		html += '<small class="text-muted">Recommendation Rate: ' + data.recommend_rate + '%</small>';
		$('#recommendation-chart').html(html)
	}
	
	function displayStrengths(strengths){
		var html = '';
		strengths.forEach(function(strength){
			html += '<span class="strength-tag">' + strength + '</span>';
		});
		$('#strengths-list').html(html)
	}
	
	function displayImprovements(improvements){
		var html = '';
		improvements.forEach(function(improvement){
			html += '<span class="improvement-tag">' + improvement + '</span>';
		});
		$('#improvements-list').html(html)
	}
	
	function displayComments(comments){
		var html = '';
		comments.forEach(function(comment){
			html += '<div class="feedback-item">' + comment + '</div>';
		});
		$('#comments-list').html(html)
	}
	
	$('#print-btn').click(function(){
		start_load()
		var ns =$('noscript').clone()
		var content = $('#printable').html()
		ns.append(content)
		var nw = window.open("Report","_blank","width=900,height=700")
		nw.document.write(ns.html())
		nw.document.close()
		nw.print()
		setTimeout(function(){
			nw.close()
			end_load()
		},750)
	})
</script>