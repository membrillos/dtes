<?php include'db_connect.php' ?>
<div class="col-lg-12">
	<div class="card card-outline card-primary">
		<div class="card-header">
			<h3 class="card-title"><i class="fas fa-list-check"></i> Evaluation Criteria Management</h3>
		</div>
		<div class="card-body">
			<div class="container-fluid">
				<div class="row">
					<!-- Criteria Form Section -->
					<div class="col-md-4">
						<div class="card card-outline card-info">
							<div class="card-header bg-info text-white">
								<h4 class="card-title mb-0"><i class="fas fa-plus-circle"></i> Criteria Form</h4>
							</div>
							<div class="card-body">
								<form action="" id="manage-criteria">
									<input type="hidden" name="id">
									<div class="form-group mb-3">
    <label for="criteria" class="form-label fw-bold">Criteria Name</label>
    <input type="text" name="criteria" class="form-control form-control-sm" placeholder="Enter criteria name (e.g., Criteria 01)" required>
</div>
<div class="form-group mb-3">
    <label for="questions" class="form-label fw-bold">Question</label>
    <textarea name="questions" class="form-control form-control-sm" rows="3" placeholder="Enter ONE question for this criteria" required></textarea>
    <small class="form-text text-muted">Enter only ONE question per criteria</small>
</div>
								</form>
							</div>
							<div class="card-footer bg-light">
								<div class="d-flex justify-content-between w-100">
									<button class="btn btn-secondary btn-flat bg-gradient-secondary" id="cancel-btn" type="button">
										<i class="fas fa-times"></i> Cancel
									</button>
									<button class="btn btn-primary btn-flat bg-gradient-primary" id="save-criteria-btn" type="button">
										<i class="fas fa-save"></i> Save Criteria
									</button>
								</div>
							</div>
						</div>
					</div> 

					<!-- Criteria List Section -->
					<div class="col-md-8">
						<div class="card card-outline card-success">
							<div class="card-header bg-success text-white">
								<h4 class="card-title mb-0"><i class="fas fa-list-ol"></i> Criteria List</h4>
							</div>
							<div class="card-body">
								<?php
									$qry = $conn->query("SELECT c.*, GROUP_CONCAT(q.question SEPARATOR ' | ') as questions FROM criteria_list c LEFT JOIN question_list q ON c.id = q.criteria_id GROUP BY c.id ORDER BY abs(c.order_by) asc ");
									if($qry->num_rows > 0):
								?>
								<div class="alert alert-info mb-3">
									<i class="fas fa-info-circle"></i> Drag and drop items to reorder criteria. Changes are saved when you click "Save Order".
								</div>
								
								<form action="" id="order-criteria" onsubmit="return false;">
									<ul class="list-group sortable-list" id="ui-sortable-list">
										<?php
										$criteria = array();
										while($row= $qry->fetch_assoc()):
											$criteria[$row['id']] = $row; 
										?>
										<li class="list-group-item criteria-item">
											<div class="d-flex justify-content-between align-items-start">
												<div class="criteria-content flex-grow-1">
													<div class="d-flex align-items-center mb-2">
														<i class="fas fa-grip-vertical text-muted me-2 handle"></i>
														<strong class="criteria-title"><?php echo ucwords($row['criteria']) ?></strong>
													</div>
													
													<?php if(!empty($row['questions'])): ?>
														<div class="questions-preview mt-3">
															<div class="question-content">
																<strong class="question-text">
																	<i class="fas fa-question-circle me-1"></i> 
																	Questions: <?php echo $row['questions'] ?>
																</strong>
															</div>
														</div>
													<?php endif; ?>
												</div>
												<div class="criteria-actions ms-3">
													<div class="dropdown">
														<button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="dropdownMenuButton<?php echo $row['id'] ?>" data-bs-toggle="dropdown" aria-expanded="false">
															<i class="fas fa-ellipsis-v"></i>
														</button>
														<ul class="dropdown-menu" aria-labelledby="dropdownMenuButton<?php echo $row['id'] ?>">
															<li>
																<a class="dropdown-item edit_criteria" href="javascript:void(0)" data-id="<?php echo $row['id'] ?>">
																	<i class="fas fa-edit me-2"></i> Edit
																</a>
															</li>
															<li><hr class="dropdown-divider"></li>
															<li>
																<a class="dropdown-item text-danger delete_criteria" href="javascript:void(0)" data-id="<?php echo $row['id'] ?>">
																	<i class="fas fa-trash me-2"></i> Delete
																</a>
															</li>
														</ul>
													</div>
												</div>
											</div>
											<input type="hidden" name="criteria_id[]" value="<?php echo $row['id'] ?>">
										</li>
										<?php endwhile; ?>
									</ul>
									
									<!-- Save Order Button moved here -->
									<div class="mt-3 text-end">
										<button class="btn btn-success btn-flat" id="save-order-btn" type="button">
											<i class="fas fa-save"></i> Save Order
										</button>
									</div>
								</form>
								<?php else: ?>
									<div class="text-center py-5">
										<i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
										<h5 class="text-muted">No Criteria Found</h5>
										<p class="text-muted">Start by adding your first evaluation criteria using the form on the left.</p>
									</div>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<style>
	.criteria-item {
		border: 1px solid #e3e6f0;
		border-radius: 8px;
		margin-bottom: 16px;
		padding: 20px;
		transition: all 0.3s ease;
		background: #fff;
		cursor: move;
		position: relative;
	}
	
	.criteria-item:hover {
		box-shadow: 0 4px 12px rgba(0,0,0,0.1);
		transform: translateY(-2px);
		border-color: #4e73df;
	}
	
	.criteria-item.sortable-ghost {
		opacity: 0.4;
		background: #f8faf9ff;
	}
	
	.criteria-item.sortable-chosen {
		background: #e3f2fd;
	}
	
	
	/* Criteria Title - Made Smaller */
	.criteria-title {
		color: #3e9c7dff;
		font-size: 0.9rem;
		font-weight: 600;
		text-transform: uppercase;
		letter-spacing: 0.5px;
	}
	
	/* Questions - Made Bigger */
	.questions-preview {
		background: #f8f9fa;
		padding: 12px 16px;
		border-radius: 8px;
		border-left: 4px solid #4e73df;
		margin-top: 8px;
	}
	
	.question-text {
		color: #2e59d9;
		font-size: 1rem;
		font-weight: 500;
		line-height: 1.5;
	}
	
	.question-content {
		display: flex;
		align-items: flex-start;
	}
	
	.question-content i {
		color: #4e73df;
		margin-top: 2px;
	}
	
	.handle {
		cursor: grab;
		font-size: 1.1rem;
		color: #6c757d;
	}
	
	.handle:active {
		cursor: grabbing;
	}
	
	.sortable-list {
		min-height: 100px;
	}
	
	/* Dropdown Styles */
	.dropdown-toggle {
		border: 1px solid #dee2e6;
		background: white !important;
		padding: 0.25rem 0.5rem;
		border-radius: 4px;
		color: #6c757d;
	}
	
	.dropdown-toggle:hover {
		background: #f8f9fa !important;
		border-color: #6c757d;
	}
	
	.dropdown-menu {
		border: 1px solid #dee2e6;
		border-radius: 8px;
		box-shadow: 0 4px 12px rgba(0,0,0,0.1);
		min-width: 140px;
	}
	
	.dropdown-item {
		padding: 0.5rem 1rem;
		font-size: 0.875rem;
		transition: all 0.2s ease;
	}
	
	.dropdown-item:hover {
		background-color: #466172ff;
	}
	
	.dropdown-item.text-danger:hover {
		background-color: #f8d7da;
		color: #dc3545 !important;
	}
	
	/* FIX FOR THE GREEN HEADER BOX */
.card-header.bg-success {
    background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%) !important;
    border-bottom: 3px solid #155724 !important;
}

.card-header.bg-success h4.card-title {
    color: #ffffff !important;
    font-weight: 800 !important;
    font-size: 1.25rem !important;
    text-shadow: 0 2px 3px rgba(0,0,0,0.3) !important;
}

/* ALSO FIX THE BLUE HEADER */
.card-header.bg-info {
    background: linear-gradient(135deg, #17a2b8 0%, #117a8b 100%) !important;
    border-bottom: 3px solid #0f6674 !important;
}

.card-header.bg-info h4.card-title {
    color: #ffffff !important;
    font-weight: 800 !important;
    font-size: 1.25rem !important;
    text-shadow: 0 2px 3px rgba(0,0,0,0.3) !important;
}
	}
	
	.form-control {
		border: 1px solid #258f76ff;
		border-radius: 6px;
		transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
	}
	
	.form-control:focus {
		border-color: #4e73df;
		box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
	}
	
	.btn {
		border-radius: 6px;
		font-weight: 500;
		transition: all 0.3s ease;
	}
	
	.btn-primary {
		background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
		border: none;
	}
	
	.btn-primary:hover {
		background: linear-gradient(135deg, #224abe 0%, #4e73df 100%);
		transform: translateY(-1px);
		box-shadow: 0 4px 8px rgba(78, 115, 223, 0.3);
	}
	
	.alert-info {
		background: #959895ff;
		border: 1px solid #295887ff;
		color: #2e59d9;
		border-radius: 8px;
	}
	
	/* Responsive adjustments */
	@media (max-width: 768px) {
		.criteria-item {
			padding: 15px;
		}
		
		.question-text {
			font-size: 0.95rem;
		}
		
		.criteria-title {
			font-size: 0.85rem;
		}
		
		.criteria-actions {
			position: absolute;
			top: 15px;
			right: 15px;
		}
		
		.dropdown-menu {
			position: fixed !important;
			top: auto !important;
			left: auto !important;
			right: 15px !important;
			transform: none !important;
		}
	}
</style>

<!-- Include Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
	$(document).ready(function(){
		// Initialize sortable
		$('#ui-sortable-list').sortable({
			handle: '.handle',
			ghostClass: 'sortable-ghost',
			chosenClass: 'sortable-chosen',
			animation: 150
		});
		
		// Save Criteria Button
		$('#save-criteria-btn').click(function(){
			saveCriteria();
		});
		
		// Cancel Button
		$('#cancel-btn').click(function(){
			resetForm();
		});
		
		// Save Order Button - FIXED
		$('#save-order-btn').click(function(e){
			e.preventDefault(); // Prevent form submission
			saveOrder();
		});
		
		// Edit criteria - Fixed event delegation
		$(document).on('click', '.edit_criteria', function(){
			var id = $(this).attr('data-id')
			var criteria = <?php echo json_encode($criteria) ?>;
			
			if(criteria[id]) {
				// Populate form with criteria and questions only
				$('#manage-criteria').find("[name='id']").val(criteria[id].id)
				$('#manage-criteria').find("[name='criteria']").val(criteria[id].criteria)
				$('#manage-criteria').find("[name='questions']").val(criteria[id].questions || '')
				
				// Scroll to form
				$('html, body').animate({
					scrollTop: $("#manage-criteria").offset().top - 100
				}, 500);
				
				// Change button text
				$('#save-criteria-btn').html('<i class="fas fa-sync"></i> Update Criteria');
				
				// Close dropdown
				var dropdown = new bootstrap.Dropdown($(this).closest('.dropdown').find('.dropdown-toggle')[0]);
				dropdown.hide();
			}
		});
		
		// Delete criteria - Fixed event delegation
		$(document).on('click', '.delete_criteria', function(){
			var criteriaId = $(this).attr('data-id');
			var criteriaName = $(this).closest('.criteria-item').find('.criteria-title').text();
			
			// Close dropdown first
			var dropdown = new bootstrap.Dropdown($(this).closest('.dropdown').find('.dropdown-toggle')[0]);
			dropdown.hide();
			
			// Show confirmation
			setTimeout(function() {
				_conf("Are you sure you want to delete the criteria: <strong>'" + criteriaName + "'</strong>? This action cannot be undone.","delete_criteria",[criteriaId]);
			}, 300);
		});
		
		// Reset form function
		function resetForm() {
			$('#manage-criteria')[0].reset();
			$('#manage-criteria').find('input:hidden').val('');
			$('#save-criteria-btn').html('<i class="fas fa-save"></i> Save Criteria');
		}
		
		// Save criteria function - SAME
		function saveCriteria() {
			var formData = $('#manage-criteria').serialize();
			var criteriaName = $('#manage-criteria').find('[name="criteria"]').val();
			var questions = $('#manage-criteria').find('[name="questions"]').val();
			
			if(!criteriaName.trim()) {
				alert_toast("Please enter a criteria name.","error");
				return;
			}
			
			if(!questions.trim()) {
				alert_toast("Please enter questions for this criteria.","error");
				return;
			}
			
			start_load();
			
			$.ajax({
				url:'ajax.php?action=save_criteria',
				method:'POST',
				data: formData,
				success:function(resp){
					if(resp == 1){
						alert_toast("Criteria saved successfully!","success");
						setTimeout(function(){
							location.reload();	
						},1750);
					}else if(resp == 2){
						alert_toast("Criteria name already exists. Please choose a different name.","error");
						end_load();
					}else{
						alert_toast("An error occurred while saving. Please try again.","error");
						end_load();
					}
				},
				error:function(){
					alert_toast("An error occurred while saving. Please try again.","error");
					end_load();
				}
			});
		}
		
		// Save order function - FIXED: No page reload
		function saveOrder() {
			var formData = $('#order-criteria').serialize();
			
			if($('#ui-sortable-list li').length === 0) {
				alert_toast("No criteria to reorder.","warning");
				return;
			}
			
			start_load();
			
			$.ajax({
				url:'ajax.php?action=save_criteria_order',
				method:'POST',
				data: formData,
				success:function(resp){
					if(resp == 1){
						alert_toast("Criteria order saved successfully!","success");
						end_load(); // IMPORTANT: Stop loading, no page reload
					}else{
						alert_toast("An error occurred while saving order. Please try again.","error");
						end_load();
					}
				},
				error:function(){
					alert_toast("An error occurred while saving order. Please try again.","error");
					end_load();
				}
			});
		}
		
		// Enter key support for form
		$('#manage-criteria input').keypress(function(e){
			if(e.which == 13) {
				saveCriteria();
				return false;
			}
		});
	});
	
	function delete_criteria($id){
		start_load();
		$.ajax({
			url:'ajax.php?action=delete_criteria',
			method:'POST',
			data:{id:$id},
			success:function(resp){
				if(resp==1){
					alert_toast("Criteria deleted successfully",'success');
					setTimeout(function(){
						location.reload();
					},1500);
				}else{
					alert_toast("An error occurred while deleting. Please try again.",'error');
					end_load();
				}
			},
			error:function(){
				alert_toast("An error occurred while deleting. Please try again.",'error');
				end_load();
			}
		});
	}
	
	function make_default($id){
		start_load();
		$.ajax({
			url:'ajax.php?action=make_default',
			method:'POST',
			data:{id:$id},
			success:function(resp){
				if(resp==1){
					alert_toast("Default criteria year updated successfully",'success');
					setTimeout(function(){
						location.reload();
					},1500);
				}else{
					alert_toast("An error occurred. Please try again.",'error');
					end_load();
				}
			},
			error:function(){
				alert_toast("An error occurred. Please try again.",'error');
				end_load();
			}
		});
	}
</script> 