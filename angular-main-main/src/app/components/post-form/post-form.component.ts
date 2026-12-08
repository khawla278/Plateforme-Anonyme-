import { Component, EventEmitter, Input, OnChanges, Output, SimpleChanges } from '@angular/core';

export interface PostFormData {
  titre: string;
  contenu: string;
  categorie_id: number;
  image: File | null;
  confirm_privacy?: boolean;
}

@Component({
  selector: 'app-post-form',
  templateUrl: './post-form.component.html',
  styleUrls: ['./post-form.component.css']
})
export class PostFormComponent implements OnChanges {

  @Input() categories: any[] = [];
  @Input() posting = false;
  @Input() error = '';
  @Input() privacyWarning = '';          // message renvoyé par Laravel (code 409)
  @Input() selectedCategoryId: number | null = null;

  @Output() submitPost = new EventEmitter<PostFormData>();
  @Output() cancel = new EventEmitter<void>();
  @Output() dismissWarning = new EventEmitter<void>();

  postData = {
    titre: '',
    contenu: '',
    categorie_id: 0
  };

  selectedFile: File | null = null;
  selectedFileName = '';

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['selectedCategoryId'] && this.selectedCategoryId != null) {
      this.postData.categorie_id = this.selectedCategoryId;
    } else if (changes['categories'] && this.categories.length > 0 && !this.postData.categorie_id) {
      this.postData.categorie_id = this.categories[0].id;
    }
  }

  formatDate(dateString: string | null | undefined): string {
    if (!dateString) return '';

    const date = new Date(dateString);

    return date.toLocaleDateString('fr-FR', {
      day: '2-digit',
      month: 'long',
      year: 'numeric'
    }) + ' à ' + date.toLocaleTimeString('fr-FR', {
      hour: '2-digit',
      minute: '2-digit'
    });
  }

  onFileSelected(event: any): void {
    const file = event.target.files[0];

    if (file) {
      this.selectedFile = file;
      this.selectedFileName = file.name;
    } else {
      this.selectedFile = null;
      this.selectedFileName = '';
    }
  }

  get canSubmit(): boolean {
    return !this.posting
      && this.postData.titre.trim().length > 0
      && this.postData.contenu.trim().length > 0
      && !!this.postData.categorie_id;
  }

  /**
   * Si l'utilisateur modifie le texte pendant l'avertissement de confidentialité,
   * on retire l'avertissement : le nouveau texte sera de nouveau analysé à l'envoi.
   */
  onFieldChange(): void {
    if (this.privacyWarning) {
      this.dismissWarning.emit();
    }
  }

  submit(confirmPrivacy = false): void {
    if (!this.canSubmit) return;
    this.submitPost.emit({
      titre: this.postData.titre.trim(),
      contenu: this.postData.contenu.trim(),
      categorie_id: Number(this.postData.categorie_id),
      image: this.selectedFile,
      confirm_privacy: confirmPrivacy
    });
  }

  // Peut être appelé par le parent après une publication réussie
  reset(): void {
    this.postData.titre = '';
    this.postData.contenu = '';
    this.postData.categorie_id = this.selectedCategoryId ?? this.categories[0]?.id ?? 0;
    this.selectedFile = null;
    this.selectedFileName = '';
  }

  onEditText(): void {
    this.dismissWarning.emit();
  }

  onCancel(): void {
    this.cancel.emit();
  }
}