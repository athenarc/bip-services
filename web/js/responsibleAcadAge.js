/*
 * Datepicker pop-up to define academic gaps
   Rag : Responsible academic age (Gap-adjusted academic age, formerly 'Fair academic age')
 */

$(document).ready(() => {
    $('#Rag-form').submit(e => {
        e.preventDefault();
        const $ragInputs = $('#Rag-form :input');
        const ragValues = {};
        let ragValuesLength = 0;
        $ragInputs.each(function () {
            // get values only from elements with tag name set
            if (this.name && $(this).val()) {
                ragValues[this.name] = $(this).val();
                ragValuesLength += 1;
            }
        });

        if (ragValuesLength !== 3) {
            alert('Fields cannot be blank!');
            return;
        }
        const startDate = Date.parse(ragValues.from_date);
        const endDate = Date.parse(ragValues.to_date);

        if (isNaN(startDate) || isNaN(endDate)) {
            alert('Invalid Dates');
            return;
        }
        if (startDate === endDate) {
            alert('End date should be greater than Start date');
            return;
        }
        if (startDate > endDate) {
            alert('Invalid Date Range');
            return;
        }
        // Required for post requests in yii
        const csrfToken = $('meta[name="csrf-token"]').attr('content');
        // Do the required ajax action
        $.ajax(
            {
                url: `${appBaseUrl}/scholar/add-rag`,
                type: 'POST',
                data:
            {
                'description': ragValues.Rag_Description,
                'from_date': ragValues.from_date,
                'to_date': ragValues.to_date,
                _csrf: csrfToken,
            },
                success: function ({ found_date_period, new_rag_data }) {
                    if (found_date_period) {
                        alert('Date interval already exists');
                    } else if (!new_rag_data.id) {
                        alert('Invalid date');
                    } else {
                        const newRag = $('<tr></tr>').attr('id', `rag_${new_rag_data.id}`);
                        newRag.append($('<td></td>').addClass('col-xs-5').text(new_rag_data.description));
                        newRag.append(
                            $('<td></td>')
                                .addClass('col-xs-5')
                                .text(`${new_rag_data.from_date} to ${new_rag_data.to_date}`)
                        );
                        newRag.append(
                            $('<td></td>')
                                .addClass('col-xs-1 text-right')
                                .append(
                                    $('<button></button>')
                                        .attr('type', 'button')
                                        .addClass('rag-delete btn btn-xs')
                                        .append($('<i></i>').attr('role', 'button').addClass('fa-solid fa-xmark'))
                                )
                        );

                        // append current item
                        $('#academic-age-datepicker-modal').find('tbody').append(newRag);
                        if ($('#academic-age-datepicker-modal').find('tbody').children().length > 0) {
                            $('#no-rag-dates').hide();
                        }
                    }
                },
                error: function (e) {
                    alert('There was an error processing your request!');
                    location.reload();
                },
            });
    });

    $(document).on('click', '.rag-delete', function () {
        const removedElement = $(this).closest('tr');
        const ragId = removedElement.attr('id').replace('rag_', '');

        // Required for post requests in yii
        const csrfToken = $('meta[name="csrf-token"]').attr('content');
        // Do the required ajax action
        $.ajax(
            {
                url: `${appBaseUrl}/scholar/remove-rag`,
                type: 'POST',
                data:
            {
                'rag_id': ragId,
                _csrf: csrfToken,
            },
                success: function () {
                    removedElement.fadeOut('slow', () => {
                        removedElement.remove();
                        $.when(removedElement.remove()).then(() => {
                            if ($('#academic-age-datepicker-modal').find('tbody').children().length == 0) {
                                $('#no-rag-dates').show();
                            }
                        });
                    });
                },
                error: function (e) {
                    alert('There was an error processing your request!');
                    location.reload();
                },
            });
    });

    $('#academic-age-datepicker-modal.edit_perm').on('hide.bs.modal', e => {
        const minYear = $('#academic-age-indicator').data('minYear');
        const academicAge = $('#academic-age-indicator').data('academicAge');

        // Required for post requests in yii
        const csrfToken = $('meta[name="csrf-token"]').attr('content');
        // Do the required ajax action
        $.ajax(
            {
                url: `${appBaseUrl}/scholar/update-rag`,
                type: 'POST',
                data:
            {
                'min_year': minYear,
                'academic_age': academicAge,
                _csrf: csrfToken,
            },
                success: function ({ responsible_academic_age }) {
                // update html element value
                    $('#responsible-academic-age').text(responsible_academic_age);
                },
                error: function (e) {
                    alert('There was an error processing your request!');
                    location.reload();
                },
            });
    });
});
