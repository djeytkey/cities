@extends('layout.main')

@section('content')
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible text-center"><button type="button" class="close"
                data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{!! session()->get('message') !!}
        </div>
    @endif
    @if (session()->has('message1'))
        <div class="alert alert-success alert-dismissible text-center"><button type="button" class="close"
                data-dismiss="alert" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button>{!! session()->get('message1') !!}</div>
    @endif
    @if (session()->has('message2'))
        <div class="alert alert-success alert-dismissible text-center"><button type="button" class="close"
                data-dismiss="alert" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button>{{ session()->get('message2') }}</div>
    @endif
    @if (session()->has('message3'))
        <div class="alert alert-danger alert-dismissible text-center"><button type="button" class="close"
                data-dismiss="alert" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button>{{ session()->get('message3') }}</div>
    @endif
    @if (session()->has('not_permitted'))
        <div class="alert alert-danger alert-dismissible text-center"><button type="button" class="close"
                data-dismiss="alert" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button>{{ session()->get('not_permitted') }}</div>
    @endif
    
    <style>
        /*.table-responsive .row, .dataTables_info, .dataTables_paginate {
            display: none;
        }*/
    </style>

    <section>
        @if (in_array('users-add', $all_permission))
            <div class="px-4 float-left">
                <a href="{{ route('user.create') }}" class="btn btn-info"><i class="dripicons-plus"></i>
                    {{ trans('file.Add User') }}</a>
            </div>
        @endif
        {{-- <div class="px-4 float-right">
            @if ($offset > 10)
            <?php 
                $offset_prev = $offset - 20;
            ?>
            <a href="{{ ($offset_prev == 0) ? route('user.index') : route('user.pagination', ['id' => $offset_prev]) }}" class="btn btn-success"><i class="dripicons-media-previous"></i> 
                {{ trans('file.Previous 10') }}
            </a>
            @endif
            <a href="{{ route('user.pagination', ['id' => $offset]) }}" class="btn btn-success">
                {{ trans('file.Next 10') }} <i class="dripicons-media-next"></i>
            </a>
        </div> --}}
        
        <div class="table-responsive">
            <table id="user-table" class="table">
                <thead>
                    <tr>
                        <th class="not-exported"></th>
                        <th>{{ trans('file.UserName') }}</th>
                        <th>{{ trans('file.Email') }}</th>
                        <th>{{ trans('file.Company Name') }}</th>
                        <th>{{ trans('file.Phone Number') }}</th>
                        <th>{{ trans('file.Discount') }}</th>
                        <th>{{ trans('file.Gain') }}</th>
                        <th>{{ trans('file.Paid') }}</th>
                        <th>{{ trans('file.Remaining') }}</th>
                        <th>{{ trans('file.Role') }}</th>
                        <th>{{ trans('file.VIP') }}</th>
                        <th>{{ trans('file.Status') }}</th>
                        <th class="not-exported">{{ trans('file.action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lims_user_list as $key => $user)
                        <tr data-id="{{ $user->id }}">
                            <td>{{ $key }}</td>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->company_name }}</td>
                            <td>{{ $user->phone }}</td>
                            <td>{{ number_format($user->discount, 2, '.', ' ') }} %</td>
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
                            <td>{{ number_format($profit, 2, '.', ' ') }}</td>
                            <td>{{ number_format($total_withdraws, 2, '.', ' ') }}</td>
                            <td>{{ number_format($reste, 2, '.', ' ') }}</td>
                            
                            <?php $role = DB::table('roles')->find($user->role_id); ?>
                            <td>{{ $role->name }}</td>
                            <td>
                                <input type="checkbox" data-id="{{ $user->id }}" data-toggle="toggle" data-size="xs"
                                    data-style="slow" data-on="{{ trans('file.Oui') }}" data-off="{{ trans('file.No') }}" data-onstyle="success" data-offstyle="danger" class="vip-checkbox" value="{{$user->is_vip}}" @if($user->is_vip) checked @endif>
                            </td>
                            @if ($user->is_active)
                                <td>
                                    <div class="badge badge-success">Active</div>
                                </td>
                            @else
                                <td>
                                    <div class="badge badge-danger">Inactive</div>
                                </td>
                            @endif
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-default btn-sm dropdown-toggle"
                                        data-toggle="dropdown" aria-haspopup="true"
                                        aria-expanded="false">{{ trans('file.action') }}
                                        <span class="caret"></span>
                                        <span class="sr-only">Toggle Dropdown</span>
                                    </button>
                                    <ul class="dropdown-menu edit-options dropdown-menu-right dropdown-default"
                                        user="menu">
                                        @if (in_array('users-edit', $all_permission))
                                            <li>
                                                <a href="{{ route('user.edit', $user->id) }}" class="btn btn-link"><i
                                                        class="dripicons-document-edit"></i> {{ trans('file.edit') }}</a>
                                            </li>
                                        @endif
                                        <li class="divider"></li>
                                        @if ($user->is_active)
                                            <li>
                                                <a href="{{ route('impersonate', $user->id) }}" class="btn btn-link"><i
                                                        class="dripicons-swap"></i> Connect</a>
                                            </li>
                                        @endif
                                        <li class="divider"></li>
                                        @if (in_array('users-delete', $all_permission) && $user->role_id > 2)
                                            {{ Form::open(['route' => ['user.destroy', $user->id], 'method' => 'DELETE']) }}
                                            <li>
                                                <button type="submit" class="btn btn-link"
                                                    onclick="return confirmDelete()"><i class="dripicons-trash"></i>
                                                    {{ trans('file.delete') }}</button>
                                            </li>
                                            {{ Form::close() }}
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @endforeach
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
                'lengthMenu': '_MENU_ {{ trans('file.records per page') }}',
                "info": '<small>{{ trans('file.Showing') }} _START_ - _END_ (_TOTAL_)</small>',
                "search": '{{ trans('file.Search') }}',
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
                    text: '{{ trans('file.PDF') }}',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    },
                },
                {
                    extend: 'csv',
                    text: '{{ trans('file.CSV') }}',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    },
                },
                {
                    extend: 'print',
                    text: '{{ trans('file.Print') }}',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    },
                },
                // {
                //     text: '{{ trans('file.delete') }}',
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
                    text: '{{ trans('file.Column visibility') }}',
                    columns: ':gt(0)'
                },
            ],
        });

        if (all_permission.indexOf("users-delete") == -1)
            $('.buttons-delete').addClass('d-none');
    </script>
@endsection
