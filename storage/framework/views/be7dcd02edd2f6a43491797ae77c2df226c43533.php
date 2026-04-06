<?php $__env->startSection('content'); ?>
    <?php if(session()->has('message')): ?>
        <div class="alert alert-success alert-dismissible text-center"><button type="button" class="close"
                data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button><?php echo session()->get('message'); ?>

        </div>
    <?php endif; ?>
    <?php if(session()->has('message1')): ?>
        <div class="alert alert-success alert-dismissible text-center"><button type="button" class="close"
                data-dismiss="alert" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button><?php echo session()->get('message1'); ?></div>
    <?php endif; ?>
    <?php if(session()->has('message2')): ?>
        <div class="alert alert-success alert-dismissible text-center"><button type="button" class="close"
                data-dismiss="alert" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button><?php echo e(session()->get('message2')); ?></div>
    <?php endif; ?>
    <?php if(session()->has('message3')): ?>
        <div class="alert alert-danger alert-dismissible text-center"><button type="button" class="close"
                data-dismiss="alert" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button><?php echo e(session()->get('message3')); ?></div>
    <?php endif; ?>
    <?php if(session()->has('not_permitted')): ?>
        <div class="alert alert-danger alert-dismissible text-center"><button type="button" class="close"
                data-dismiss="alert" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button><?php echo e(session()->get('not_permitted')); ?></div>
    <?php endif; ?>
    
    <style>
        /*.table-responsive .row, .dataTables_info, .dataTables_paginate {
            display: none;
        }*/
    </style>

    <section>
        <?php if(in_array('users-add', $all_permission)): ?>
            <div class="px-4 float-left">
                <a href="<?php echo e(route('user.create')); ?>" class="btn btn-info"><i class="dripicons-plus"></i>
                    <?php echo e(trans('file.Add User')); ?></a>
            </div>
        <?php endif; ?>
        
        
        <div class="table-responsive">
            <table id="user-table" class="table">
                <thead>
                    <tr>
                        <th class="not-exported"></th>
                        <th><?php echo e(trans('file.UserName')); ?></th>
                        <th><?php echo e(trans('file.Email')); ?></th>
                        <th><?php echo e(trans('file.Company Name')); ?></th>
                        <th><?php echo e(trans('file.Phone Number')); ?></th>
                        <th><?php echo e(trans('file.Discount')); ?></th>
                        <th><?php echo e(trans('file.Gain')); ?></th>
                        <th><?php echo e(trans('file.Paid')); ?></th>
                        <th><?php echo e(trans('file.Remaining')); ?></th>
                        <th><?php echo e(trans('file.Role')); ?></th>
                        <th><?php echo e(trans('file.VIP')); ?></th>
                        <th><?php echo e(trans('file.Status')); ?></th>
                        <th class="not-exported"><?php echo e(trans('file.action')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $lims_user_list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr data-id="<?php echo e($user->id); ?>">
                            <td><?php echo e($key); ?></td>
                            <td><?php echo e($user->name); ?></td>
                            <td><?php echo e($user->email); ?></td>
                            <td><?php echo e($user->company_name); ?></td>
                            <td><?php echo e($user->phone); ?></td>
                            <td><?php echo e(number_format($user->discount, 2, '.', ' ')); ?> %</td>
                            <?php
                                $total_gain = DB::select("
                                                            SELECT DISTINCT
                                                                SUM(g.grand_total) AS grand_total,
                                                                SUM(g.total_livraison) AS livraison,
                                                                SUM(g.total_discount) AS discount,
                                                                SUM(g.total_original_price) AS original_price
                                                            FROM gains g
                                                            	LEFT JOIN sales s ON g.sale_id = s.id
                                                            WHERE
                                                            	s.delivery_status = '4'
                                                            	AND s.user_id = '".$user->id."';
                                                        ");
                                                        
                                $profit = $total_gain[0]->grand_total + $total_gain[0]->discount - $total_gain[0]->livraison - $total_gain[0]->original_price;
                                
                                $total_gain_fact = DB::select("
                                                            SELECT DISTINCT
                                                                SUM(g.grand_total) AS grand_total,
                                                                SUM(g.total_livraison) AS livraison,
                                                                SUM(g.total_discount) AS discount,
                                                                SUM(g.total_original_price) AS original_price
                                                            FROM gains g
                                                            	LEFT JOIN sales s ON g.sale_id = s.id
                                                            WHERE
                                                            	s.delivery_status = '4'
                                                            	AND s.withdrawal_id IS NOT NULL
                                                            	AND s.user_id = '".$user->id."';
                                                        ");
                                                        
                                $total_withdraws = $total_gain_fact[0]->grand_total + $total_gain_fact[0]->discount - $total_gain_fact[0]->livraison - $total_gain_fact[0]->original_price;
                    
                                $reste = $profit - $total_withdraws;
                            ?>
                            <td><?php echo e(number_format($profit, 2, '.', ' ')); ?></td>
                            <td><?php echo e(number_format($total_withdraws, 2, '.', ' ')); ?></td>
                            <td><?php echo e(number_format($reste, 2, '.', ' ')); ?></td>
                            
                            <?php $role = DB::table('roles')->find($user->role_id); ?>
                            <td><?php echo e($role->name); ?></td>
                            <td>
                                <input type="checkbox" data-id="<?php echo e($user->id); ?>" data-toggle="toggle" data-size="xs"
                                    data-style="slow" data-on="<?php echo e(trans('file.Oui')); ?>" data-off="<?php echo e(trans('file.No')); ?>" data-onstyle="success" data-offstyle="danger" class="vip-checkbox" value="<?php echo e($user->is_vip); ?>" <?php if($user->is_vip): ?> checked <?php endif; ?>>
                            </td>
                            <?php if($user->is_active): ?>
                                <td>
                                    <div class="badge badge-success">Active</div>
                                </td>
                            <?php else: ?>
                                <td>
                                    <div class="badge badge-danger">Inactive</div>
                                </td>
                            <?php endif; ?>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-default btn-sm dropdown-toggle"
                                        data-toggle="dropdown" aria-haspopup="true"
                                        aria-expanded="false"><?php echo e(trans('file.action')); ?>

                                        <span class="caret"></span>
                                        <span class="sr-only">Toggle Dropdown</span>
                                    </button>
                                    <ul class="dropdown-menu edit-options dropdown-menu-right dropdown-default"
                                        user="menu">
                                        <?php if(in_array('users-edit', $all_permission)): ?>
                                            <li>
                                                <a href="<?php echo e(route('user.edit', $user->id)); ?>" class="btn btn-link"><i
                                                        class="dripicons-document-edit"></i> <?php echo e(trans('file.edit')); ?></a>
                                            </li>
                                        <?php endif; ?>
                                        <li class="divider"></li>
                                        <?php if($user->is_active): ?>
                                            <li>
                                                <a href="<?php echo e(route('impersonate', $user->id)); ?>" class="btn btn-link"><i
                                                        class="dripicons-swap"></i> Connect</a>
                                            </li>
                                        <?php endif; ?>
                                        <li class="divider"></li>
                                        <?php if(in_array('users-delete', $all_permission) && $user->role_id > 2): ?>
                                            <?php echo e(Form::open(['route' => ['user.destroy', $user->id], 'method' => 'DELETE'])); ?>

                                            <li>
                                                <button type="submit" class="btn btn-link"
                                                    onclick="return confirmDelete()"><i class="dripicons-trash"></i>
                                                    <?php echo e(trans('file.delete')); ?></button>
                                            </li>
                                            <?php echo e(Form::close()); ?>

                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
    </section>

    <script type="text/javascript">
        $("ul#people").siblings('a').attr('aria-expanded', 'true');
        $("ul#people").addClass("show");
        $("ul#people #user-list-menu").addClass("active");

        var user_id = [];
        var user_verified = 1;
        var all_permission = <?php echo json_encode($all_permission); ?>;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        function confirmDelete() {
            if (confirm("Are you sure want to delete?")) {
                return true;
            }
            return false;
        }

        $(".vip-checkbox").change(function() {
            var id = $(this).closest("tr").attr("data-id");
            $.ajax({
                type: 'POST',
                url: 'user/vip' /*+ id*/,
                data: {
                    user_id : id
                }
            });
            // if ($(this).prop("checked") == true) {
            //     alert("checked : " + id);
            // } else {
            //     alert("not checked : " + id);
            // }
        });

        $('#user-table').DataTable({
            "order": [],
            // "searching": false,
            'language': {
                'lengthMenu': '_MENU_ <?php echo e(trans('file.records per page')); ?>',
                "info": '<small><?php echo e(trans('file.Showing')); ?> _START_ - _END_ (_TOTAL_)</small>',
                "search": '<?php echo e(trans('file.Search')); ?>',
                'paginate': {
                    'previous': '<i class="dripicons-chevron-left"></i>',
                    'next': '<i class="dripicons-chevron-right"></i>'
                }
            },
            'columnDefs': [{
                    "orderable": false,
                    'targets': [0, 8]
                },
                {
                    'render': function(data, type, row, meta) {
                        if (type === 'display') {
                            data =
                                '<div class="checkbox"><input type="checkbox" class="dt-checkboxes"><label></label></div>';
                        }

                        return data;
                    },
                    'checkboxes': {
                        'selectRow': true,
                        'selectAllRender': '<div class="checkbox"><input type="checkbox" class="dt-checkboxes"><label></label></div>'
                    },
                    'targets': [0]
                }
            ],
            'select': {
                style: 'multi',
                selector: 'td:first-child'
            },
            'lengthMenu': [
                [10, 25, 50, -1],
                [10, 25, 50, "All"]
            ],
            dom: '<"row"lfB>rtip',
            buttons: [{
                    extend: 'pdf',
                    text: '<?php echo e(trans('file.PDF')); ?>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    },
                },
                {
                    extend: 'csv',
                    text: '<?php echo e(trans('file.CSV')); ?>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    },
                },
                {
                    extend: 'print',
                    text: '<?php echo e(trans('file.Print')); ?>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    },
                },
                // {
                //     text: '<?php echo e(trans('file.delete')); ?>',
                //     className: 'buttons-delete',
                //     action: function(e, dt, node, config) {
                //         if (user_verified == '1') {
                //             user_id.length = 0;
                //             $(':checkbox:checked').each(function(i) {
                //                 if (i) {
                //                     user_id[i - 1] = $(this).closest('tr').data('id');
                //                 }
                //             });
                //             if (user_id.length && confirm("Are you sure want to delete?")) {
                //                 $.ajax({
                //                     type: 'POST',
                //                     url: 'user/deletebyselection',
                //                     data: {
                //                         userIdArray: user_id
                //                     },
                //                     success: function(data) {
                //                         alert(data);
                //                     }
                //                 });
                //                 dt.rows({
                //                     page: 'current',
                //                     selected: true
                //                 }).remove().draw(false);
                //             } else if (!user_id.length)
                //                 alert('No user is selected!');
                //         } else
                //             alert('This feature is disable for demo!');
                //     }
                // },
                {
                    extend: 'colvis',
                    text: '<?php echo e(trans('file.Column visibility')); ?>',
                    columns: ':gt(0)'
                },
            ],
        });

        if (all_permission.indexOf("users-delete") == -1)
            $('.buttons-delete').addClass('d-none');
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout.main', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home2/vidu3124/magasin.nourehijab-affiliate.com/resources/views/user/index.blade.php ENDPATH**/ ?>