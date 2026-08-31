package model

// ReportRequest is the request payload to report proxy failure or success.
type ReportRequest struct {
	ID      string `json:"id"`
	Success bool   `json:"success"`
	Message string `json:"message,omitempty"`
}

// Validate checks that the report request has required fields.
func (r *ReportRequest) Validate() error {
	if r.ID == "" {
		return ErrInvalidID
	}
	return nil
}
