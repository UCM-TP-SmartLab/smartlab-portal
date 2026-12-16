import { Component, inject } from "@angular/core";
import { FormControl, Validators } from "@angular/forms";
import { MAT_DIALOG_DATA } from "@angular/material/dialog";
@Component({
  selector: "sl-confirm-dialog",
  standalone: false,
  templateUrl: "./confirm-dialog.component.html",
})
export class ConfirmDialogComponent {
  readonly data = inject<{
    title: string;
    message?: string;
    requireReason?: boolean;
  }>(MAT_DIALOG_DATA);
  readonly reason = new FormControl("", {
    nonNullable: true,
    validators: [
      Validators.required,
      Validators.pattern(/\S/),
      Validators.maxLength(1000),
    ],
  });
}
