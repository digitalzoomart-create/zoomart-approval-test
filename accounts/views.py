from django.contrib import messages
from django.contrib.auth.decorators import login_required
from django.http import Http404
from django.shortcuts import get_object_or_404, redirect, render

from core.models import Department
from .forms import DepartmentForm, PersonForm
from .models import User


def _require_admin(user):
    if not user.is_admin_role:
        raise Http404


@login_required
def team_list(request):
    _require_admin(request.user)
    departments = (
        Department.objects.filter(is_active=True)
        .select_related("manager")
        .prefetch_related("members")
        .order_by("name")
    )
    company_wide = (
        User.objects.filter(groups__name__in=["Finance", "Senior Management", "Procurement Manager", "Administrator"])
        .distinct()
        .order_by("first_name", "last_name")
    )
    return render(
        request,
        "accounts/team_list.html",
        {
            "departments": departments,
            "company_wide": company_wide,
        },
    )


@login_required
def person_create(request):
    _require_admin(request.user)
    if request.method == "POST":
        form = PersonForm(request.POST, is_new=True)
        if form.is_valid():
            form.save()
            messages.success(request, f"{form.instance.get_full_name() or form.instance.username} დაემატა.")
            return redirect("team_list")
    else:
        form = PersonForm(is_new=True)
    return render(request, "accounts/team_form.html", {"form": form, "is_new": True})


@login_required
def person_edit(request, pk):
    _require_admin(request.user)
    obj = get_object_or_404(User, pk=pk)
    if request.method == "POST":
        form = PersonForm(request.POST, instance=obj, is_new=False)
        if form.is_valid():
            form.save()
            messages.success(request, f"{obj.get_full_name() or obj.username} განახლდა.")
            return redirect("team_list")
    else:
        form = PersonForm(instance=obj, is_new=False)
    return render(request, "accounts/team_form.html", {"form": form, "is_new": False, "obj": obj})


@login_required
def person_toggle_active(request, pk):
    _require_admin(request.user)
    obj = get_object_or_404(User, pk=pk)
    if request.method == "POST":
        if obj.id == request.user.id:
            messages.error(request, "საკუთარი ანგარიშის დეაქტივაცია ვერ მოხერხდება.")
        else:
            obj.is_active = not obj.is_active
            obj.is_active_employee = obj.is_active
            obj.save(update_fields=["is_active", "is_active_employee"])
            messages.success(
                request,
                f"{obj.get_full_name() or obj.username} " + ("გააქტიურდა." if obj.is_active else "დეაქტივირდა."),
            )
    return redirect("team_list")


@login_required
def department_create(request):
    _require_admin(request.user)
    if request.method == "POST":
        form = DepartmentForm(request.POST)
        if form.is_valid():
            form.save()
            messages.success(request, "დეპარტამენტი დაემატა.")
            return redirect("team_list")
    else:
        form = DepartmentForm()
    return render(request, "accounts/department_form.html", {"form": form, "is_new": True})


@login_required
def department_edit(request, pk):
    _require_admin(request.user)
    obj = get_object_or_404(Department, pk=pk)
    if request.method == "POST":
        form = DepartmentForm(request.POST, instance=obj)
        if form.is_valid():
            form.save()
            messages.success(request, "დეპარტამენტი განახლდა.")
            return redirect("team_list")
    else:
        form = DepartmentForm(instance=obj)
    return render(request, "accounts/department_form.html", {"form": form, "is_new": False, "obj": obj})


# --- One-click full data export (for moving ZooFlow to the company's own hosting) ---

def _iso(value):
    return value.isoformat() if value else None


@login_required
def export_data(request):
    """Downloads everything (people incl. password hashes, departments,
    categories, requests, approval history, comments, attachments, payments)
    as one JSON file that the PHP version's installer can load. Superusers /
    Administrators only — the file contains password hashes."""
    _require_admin(request.user)

    import base64
    import json

    from django.http import HttpResponse
    from django.utils import timezone

    from core.models import RequestCategory
    from requests_app.models import PaymentDetail, Request, RequestApproval, RequestAttachment, RequestComment

    def dec(v):
        return None if v is None else str(v)

    attachments = []
    for a in RequestAttachment.objects.select_related("request").order_by("id"):
        content = None
        try:
            with a.file.open("rb") as fh:
                content = base64.b64encode(fh.read()).decode("ascii")
        except Exception:
            content = None  # file no longer on disk (ephemeral hosting) — keep the record
        attachments.append({
            "id": a.id, "request_id": a.request_id, "request_number": a.request.request_number,
            "original_filename": a.original_filename, "content_type": a.content_type, "file_size": a.file_size,
            "uploaded_by_id": a.uploaded_by_id, "uploaded_at": _iso(a.uploaded_at), "content_base64": content,
        })

    data = {
        "format": "zooflow-export",
        "version": 1,
        "exported_at": _iso(timezone.now()),
        "departments": [
            {"id": d.id, "name": d.name, "manager_id": d.manager_id, "is_active": d.is_active, "created_at": _iso(d.created_at)}
            for d in Department.objects.order_by("id")
        ],
        "categories": [
            {"id": c.id, "name": c.name, "description": c.description, "is_active": c.is_active, "sort_order": c.sort_order}
            for c in RequestCategory.objects.order_by("id")
        ],
        "users": [
            {
                "id": u.id, "username": u.username, "password": u.password, "first_name": u.first_name,
                "last_name": u.last_name, "email": u.email, "phone": u.phone, "is_active": u.is_active,
                "is_active_employee": u.is_active_employee, "is_superuser": u.is_superuser,
                "last_login": _iso(u.last_login), "date_joined": _iso(u.date_joined),
                "department_id": u.department_id, "groups": list(u.groups.values_list("name", flat=True)),
            }
            for u in User.objects.order_by("id")
        ],
        "requests": [
            {
                "id": r.id, "request_number": r.request_number, "title": r.title, "description": r.description,
                "requester_id": r.requester_id, "department_id": r.department_id, "category_id": r.category_id,
                "request_type": r.request_type, "priority": r.priority, "estimated_cost": dec(r.estimated_cost),
                "actual_cost": dec(r.actual_cost), "currency": r.currency, "quantity": r.quantity,
                "vendor_name": r.vendor_name, "vendor_url": r.vendor_url, "product_url": r.product_url,
                "required_by_date": _iso(r.required_by_date), "business_justification": r.business_justification,
                "notes": r.notes, "is_confidential": r.is_confidential, "status": r.status,
                "current_approver_id": r.current_approver_id, "current_approver_role": r.current_approver_role,
                "created_at": _iso(r.created_at), "updated_at": _iso(r.updated_at), "submitted_at": _iso(r.submitted_at),
            }
            for r in Request.objects.order_by("id")
        ],
        "approvals": [
            {
                "id": a.id, "request_id": a.request_id, "step_order": a.step_order, "approver_role": a.approver_role,
                "assigned_to_id": a.assigned_to_id, "decision": a.decision, "comment": a.comment,
                "decided_by_id": a.decided_by_id, "decided_at": _iso(a.decided_at), "created_at": _iso(a.created_at),
            }
            for a in RequestApproval.objects.order_by("id")
        ],
        "comments": [
            {"id": c.id, "request_id": c.request_id, "author_id": c.author_id, "message": c.message, "created_at": _iso(c.created_at)}
            for c in RequestComment.objects.order_by("id")
        ],
        "attachments": attachments,
        "payments": [
            {
                "id": p.id, "request_id": p.request_id, "actual_amount": dec(p.actual_amount),
                "invoice_number": p.invoice_number, "payment_date": _iso(p.payment_date),
                "recorded_by_id": p.recorded_by_id, "notes": p.notes, "updated_at": _iso(p.updated_at),
            }
            for p in PaymentDetail.objects.order_by("id")
        ],
    }
    response = HttpResponse(json.dumps(data, ensure_ascii=False, indent=1), content_type="application/json; charset=utf-8")
    response["Content-Disposition"] = 'attachment; filename="zooflow-export.json"'
    response["Cache-Control"] = "no-store"
    return response
